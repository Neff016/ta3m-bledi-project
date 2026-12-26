<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use Models\Conversation;
use Models\Message;
use PDO;

/**
 * Tables conversation et message. Participants : idMembre (acheteur) et l'auteur de l'annonce (vendeur).
 * Dates et anti-spam calculés par MariaDB (NOW()).
 */
class ConversationCRUD
{
    /** Anti-spam : nombre maximum de messages par membre et par minute. */
    public const MAX_PAR_MINUTE = 10;

    private const SELECT = 'SELECT c.*, a.titre AS titreAnnonce, a.statut AS statutAnnonce, a.idUtilisateur AS idVendeur,
                                   CONCAT(v.prenom, \' \', v.nom) AS vendeurNom,
                                   CONCAT(m.prenom, \' \', m.nom) AS membreNom';

    private const FROM = ' FROM conversation c
                           JOIN annonce a     ON a.idAnnonce = c.idAnnonce
                           JOIN utilisateur v ON v.idUtilisateur = a.idUtilisateur
                           JOIN utilisateur m ON m.idUtilisateur = c.idMembre';

    private PDO $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    // ---- Création

    /**
     * Ouvre ou crée la conversation. UNIQUE(idAnnonce, idMembre) évite les doublons ;
     * LAST_INSERT_ID(idConversation) renvoie alors l'id existant.
     */
    public function openOrCreate(int $idAnnonce, int $idMembre): int
    {
        $this->db->prepare('INSERT INTO conversation (idAnnonce, idMembre, dateCreation, dateDernierMessage)
                            VALUES (:a, :m, NOW(), NOW())
                            ON DUPLICATE KEY UPDATE idConversation = LAST_INSERT_ID(idConversation)')
                 ->execute(['a' => $idAnnonce, 'm' => $idMembre]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Envoie un message et prévient le destinataire (même transaction). $expediteur doit être un participant,
     * vérifié avant l'appel. GET_LOCK traite les envois d'un membre un par un : la limite anti-spam ne peut pas
     * être dépassée.
     * @return bool false si la limite anti-spam est atteinte (rien n'est enregistré)
     */
    public function addMessage(Conversation $c, int $expediteur, string $contenu): bool
    {
        $verrou = 'racines_message_' . $expediteur;
        $stmt = $this->db->prepare('SELECT GET_LOCK(:nom, 5)');
        $stmt->execute(['nom' => $verrou]);
        if ((int) $stmt->fetchColumn() !== 1) {
            return false;
        }

        try {
            if ($this->countRecent($expediteur) >= self::MAX_PAR_MINUTE) {
                return false;
            }

            $this->db->beginTransaction();
            try {
                // Conversation verrouillée en premier : deux envois simultanés ne se bloquent pas entre eux.
                $this->db->prepare('UPDATE conversation SET dateDernierMessage = NOW() WHERE idConversation = :c')
                         ->execute(['c' => $c->getIdConversation()]);
                $this->db->prepare('INSERT INTO message (idConversation, idExpediteur, contenu, dateEnvoi)
                                    VALUES (:c, :u, :contenu, NOW())')
                         ->execute(['c' => $c->getIdConversation(), 'u' => $expediteur, 'contenu' => $contenu]);

                $destinataire = $expediteur === $c->getIdMembre() ? (int) $c->getExtra('idVendeur') : $c->getIdMembre();
                (new NotificationCRUD())->notify(
                    $destinataire,
                    'nouveau_message',
                    $c->getIdAnnonce(),
                    (string) $c->getExtra('titreAnnonce'),
                    $c->getIdConversation()
                );

                $this->db->commit();
                return true;
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } finally {
            $this->db->prepare('SELECT RELEASE_LOCK(:nom)')->execute(['nom' => $verrou]);
        }
    }

    // ---- Lecture

    /** Conversation si ce membre y participe, sinon null (protection IDOR). */
    public function findForUser(int $idConversation, int $idUtilisateur): ?Conversation
    {
        $stmt = $this->db->prepare(self::SELECT . self::FROM . '
                                    WHERE c.idConversation = :id
                                      AND (c.idMembre = :membre OR a.idUtilisateur = :vendeur)');
        $stmt->execute(['id' => $idConversation, 'membre' => $idUtilisateur, 'vendeur' => $idUtilisateur]);
        $row = $stmt->fetch();
        return $row ? new Conversation($row) : null;
    }

    /**
     * Conversations d'un membre, la plus récente d'abord ; une conversation vide n'est visible que par celui
     * qui l'a ouverte.
     */
    public function findByUser(int $idUtilisateur, int $page, int $perPage): array
    {
        $where = ' WHERE c.idMembre = :membre
                      OR (a.idUtilisateur = :vendeur
                          AND EXISTS (SELECT 1 FROM message x WHERE x.idConversation = c.idConversation))';
        $params = ['membre' => $idUtilisateur, 'vendeur' => $idUtilisateur];

        $stmt = $this->db->prepare('SELECT COUNT(*)' . self::FROM . $where);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);

        $stmt = $this->db->prepare(self::SELECT . ',
                (SELECT contenu FROM message d WHERE d.idConversation = c.idConversation
                 ORDER BY d.idMessage DESC LIMIT 1) AS dernierMessage,
                (SELECT COUNT(*) FROM message n WHERE n.idConversation = c.idConversation
                 AND n.lu = 0 AND n.idExpediteur <> :moi) AS nonLus'
            . self::FROM . $where . '
                ORDER BY c.dateDernierMessage DESC, c.idConversation DESC
                LIMIT :lim OFFSET :off');
        $stmt->bindValue(':moi', $idUtilisateur, PDO::PARAM_INT);
        $stmt->bindValue(':membre', $idUtilisateur, PDO::PARAM_INT);
        $stmt->bindValue(':vendeur', $idUtilisateur, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map(fn(array $r) => new Conversation($r), $stmt->fetchAll()),
            'total' => $total,
            'pages' => $pages,
            'page'  => $page,
        ];
    }

    /** @return Message[] messages dans l'ordre d'envoi */
    public function findMessages(int $idConversation): array
    {
        $stmt = $this->db->prepare('SELECT * FROM message WHERE idConversation = :c ORDER BY idMessage');
        $stmt->execute(['c' => $idConversation]);
        return array_map(fn(array $r) => new Message($r), $stmt->fetchAll());
    }

    /** Nombre de messages reçus non lus (badge « Messages »). */
    public function countUnread(int $idUtilisateur): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM message msg
                                    JOIN conversation c ON c.idConversation = msg.idConversation
                                    JOIN annonce a      ON a.idAnnonce = c.idAnnonce
                                    WHERE msg.lu = 0 AND msg.idExpediteur <> :moi
                                      AND (c.idMembre = :membre OR a.idUtilisateur = :vendeur)');
        $stmt->execute(['moi' => $idUtilisateur, 'membre' => $idUtilisateur, 'vendeur' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    /** Messages envoyés par ce membre depuis moins d'une minute (heure de la base). */
    private function countRecent(int $idUtilisateur): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM message
                                    WHERE idExpediteur = :u AND dateEnvoi > NOW() - INTERVAL 1 MINUTE');
        $stmt->execute(['u' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    // ---- Mise à jour

    /** Marque comme lus les messages reçus de cette conversation. */
    public function markRead(int $idConversation, int $idUtilisateur): void
    {
        $this->db->prepare('UPDATE message SET lu = 1
                            WHERE idConversation = :c AND idExpediteur <> :u AND lu = 0')
                 ->execute(['c' => $idConversation, 'u' => $idUtilisateur]);
    }
}
