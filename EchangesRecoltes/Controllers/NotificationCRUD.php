<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use InvalidArgumentException;
use Models\Notification;
use PDO;

/**
 * Toutes les notifications sont créées ici. Connexion PDO partagée : appelée pendant une transaction,
 * notify() en fait partie (le rollBack l'annule aussi). Dates calculées par MariaDB (NOW()).
 */
class NotificationCRUD
{
    private PDO $db;

    /** Texte par type ; %s = titre de l'annonce (échappé à l'affichage). */
    private const TEXTES = [
        'nouvelle_proposition' => 'Nouvelle proposition reçue pour votre annonce « %s ».',
        'proposition_acceptee' => 'Votre proposition pour « %s » a été acceptée.',
        'proposition_refusee'  => 'Votre proposition pour « %s » a été refusée.',
        'nouveau_message'      => 'Nouveau message à propos de « %s ».',
        'annonce_signalee'     => 'Votre annonce « %s » a été signalée par plusieurs membres et sera vérifiée.',
        'nouvelle_annonce'     => 'Nouvelle annonce publiée : « %s ».',
    ];

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    // ---- Création

    /** Crée une notification. « nouveau_message » : une seule non lue par conversation, dont la date est actualisée. */
    public function notify(int $destinataire, string $type, int $idAnnonce, string $titreAnnonce, ?int $idConversation = null): void
    {
        if (!in_array($type, Notification::TYPES, true)) {
            throw new InvalidArgumentException('Type de notification inconnu : ' . $type);
        }
        if (($type === 'nouveau_message') !== ($idConversation !== null)) {
            throw new InvalidArgumentException('idConversation est obligatoire pour « nouveau_message » et seulement pour lui.');
        }

        $message = mb_substr(sprintf(self::TEXTES[$type], $titreAnnonce), 0, 255);

        if ($type === 'nouveau_message') {
            $stmt = $this->db->prepare('SELECT idNotification FROM notification
                                        WHERE idConversation = :c AND idUtilisateur = :u AND lue = 0
                                        LIMIT 1');
            $stmt->execute(['c' => $idConversation, 'u' => $destinataire]);
            $existante = $stmt->fetchColumn();
            if ($existante !== false) {
                $this->db->prepare('UPDATE notification SET dateNotification = NOW() WHERE idNotification = :id')
                         ->execute(['id' => (int) $existante]);
                return;
            }
        }

        $this->db->prepare('INSERT INTO notification (idUtilisateur, type, message, idAnnonce, idConversation, dateNotification)
                            VALUES (:u, :type, :msg, :a, :c, NOW())')
                 ->execute([
                     'u'    => $destinataire,
                     'type' => $type,
                     'msg'  => $message,
                     'a'    => $idAnnonce,
                     'c'    => $idConversation,
                 ]);
    }

    /**
     * Même notification pour tous les membres sauf $exclu, en une seule requête.
     * @return int nombre de notifications créées
     */
    public function notifyAllExcept(int $exclu, string $type, int $idAnnonce, string $titreAnnonce): int
    {
        if (!in_array($type, Notification::TYPES, true) || $type === 'nouveau_message') {
            throw new InvalidArgumentException('Type de notification invalide pour un envoi à tous : ' . $type);
        }

        $stmt = $this->db->prepare('INSERT INTO notification (idUtilisateur, type, message, idAnnonce, dateNotification)
                                    SELECT idUtilisateur, :type, :msg, :a, NOW()
                                    FROM utilisateur
                                    WHERE idUtilisateur <> :exclu');
        $stmt->execute([
            'type'  => $type,
            'msg'   => mb_substr(sprintf(self::TEXTES[$type], $titreAnnonce), 0, 255),
            'a'     => $idAnnonce,
            'exclu' => $exclu,
        ]);
        return $stmt->rowCount();
    }

    // ---- Lecture

    /**
     * Notifications d'un membre, les plus récentes d'abord. titreAnnonce sert à traduire le texte : voir
     * notif_text().
     */
    public function findByUser(int $idUtilisateur, int $page, int $perPage): array
    {
        $total = $this->count($idUtilisateur, false);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);

        $stmt = $this->db->prepare('SELECT n.*, a.titre AS titreAnnonce
                                    FROM notification n
                                    LEFT JOIN annonce a ON a.idAnnonce = n.idAnnonce
                                    WHERE n.idUtilisateur = :u
                                    ORDER BY n.dateNotification DESC, n.idNotification DESC
                                    LIMIT :lim OFFSET :off');
        $stmt->bindValue(':u', $idUtilisateur, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map(fn(array $r) => new Notification($r), $stmt->fetchAll()),
            'total' => $total,
            'pages' => $pages,
            'page'  => $page,
        ];
    }

    /** Notification si elle appartient à ce membre, sinon null. */
    public function findForUser(int $idNotification, int $idUtilisateur): ?Notification
    {
        $stmt = $this->db->prepare('SELECT * FROM notification WHERE idNotification = :id AND idUtilisateur = :u');
        $stmt->execute(['id' => $idNotification, 'u' => $idUtilisateur]);
        $row = $stmt->fetch();
        return $row ? new Notification($row) : null;
    }

    /** Nombre de notifications non lues (badge de la cloche). */
    public function countUnread(int $idUtilisateur): int
    {
        return $this->count($idUtilisateur, true);
    }

    private function count(int $idUtilisateur, bool $nonLuesSeulement): int
    {
        $sql = 'SELECT COUNT(*) FROM notification WHERE idUtilisateur = :u' . ($nonLuesSeulement ? ' AND lue = 0' : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['u' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    // ---- Mise à jour

    /**
     * Marque une notification comme lue ; le filtre idUtilisateur protège contre l'IDOR.
     * @return bool true si la notification appartient bien à ce membre
     */
    public function markRead(int $idNotification, int $idUtilisateur): bool
    {
        if ($this->findForUser($idNotification, $idUtilisateur) === null) {
            return false;
        }
        $this->db->prepare('UPDATE notification SET lue = 1 WHERE idNotification = :id AND idUtilisateur = :u')
                 ->execute(['id' => $idNotification, 'u' => $idUtilisateur]);
        return true;
    }

    /** Marque comme lue la notification « nouveau_message » de cette conversation. */
    public function markConversationRead(int $idConversation, int $idUtilisateur): void
    {
        $this->db->prepare('UPDATE notification SET lue = 1 WHERE idConversation = :c AND idUtilisateur = :u AND lue = 0')
                 ->execute(['c' => $idConversation, 'u' => $idUtilisateur]);
    }

    /** « Tout marquer comme lu ». @return int nombre de notifications passées à lues */
    public function markAllRead(int $idUtilisateur): int
    {
        $stmt = $this->db->prepare('UPDATE notification SET lue = 1 WHERE idUtilisateur = :u AND lue = 0');
        $stmt->execute(['u' => $idUtilisateur]);
        return $stmt->rowCount();
    }
}
