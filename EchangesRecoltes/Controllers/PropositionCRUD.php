<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use Models\Proposition;
use PDO;

class PropositionCRUD
{
    use ListQuery;

    /** Tris autorisés (liste blanche) : paramètre « tri » => expression SQL. */
    private const TRIS = [
        'annonce' => 'a.titre',
        'auteur'  => 'auteurNom',
        'date'    => 'p.dateProposition',
        'statut'  => 'CAST(p.statut AS CHAR)',
    ];

    private PDO $db;

    private const SELECT = "SELECT p.*,
                                   CONCAT(u.prenom, ' ', u.nom) AS auteurNom,
                                   u.ville                      AS auteurVille,
                                   a.titre                      AS annonceTitre,
                                   a.statut                     AS annonceStatut,
                                   a.idUtilisateur              AS proprietaireId
                            FROM proposition p
                            INNER JOIN utilisateur u ON u.idUtilisateur = p.idUtilisateur
                            INNER JOIN annonce a     ON a.idAnnonce     = p.idAnnonce";

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    public function find(int $id): ?Proposition
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.idProposition = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Proposition($row) : null;
    }

    /** Nombre de propositions « en attente » (compteur du menu de l'administration). */
    public function countPending(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM proposition WHERE statut = 'en attente'")->fetchColumn();
    }

    /**
     * Toutes les propositions, pour l'administration.
     * Filtres : statut, annonce (mot du titre), du, au ; tri et sens.
     */
    public function search(array $f, int $page, int $perPage): array
    {
        $where = $params = [];
        if (!empty($f['statut'])) {
            $where[] = 'p.statut = :statut';
            $params['statut'] = $f['statut'];
        }
        if (($f['annonce'] ?? '') !== '') {
            $where[] = 'a.titre LIKE :annonce';
            $params['annonce'] = '%' . self::escapeLike($f['annonce']) . '%';
        }
        self::period($f, 'p.dateProposition', $where, $params);

        return $this->paginate(self::SELECT, 'proposition p INNER JOIN annonce a ON a.idAnnonce = p.idAnnonce',
            $where ? ' WHERE ' . implode(' AND ', $where) : '',
            self::orderBy($f, self::TRIS, 'p.dateProposition DESC', 'p.idProposition'),
            $params, $page, $perPage, fn(array $r) => new Proposition($r));
    }

    /** @return Proposition[] */
    public function findByAnnonce(int $idAnnonce): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.idAnnonce = :a ORDER BY p.dateProposition DESC');
        $stmt->execute(['a' => $idAnnonce]);
        return array_map(fn(array $r) => new Proposition($r), $stmt->fetchAll());
    }

    /** Propositions faites par un membre. @return Proposition[] */
    public function findByUser(int $idUtilisateur): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.idUtilisateur = :u ORDER BY p.dateProposition DESC');
        $stmt->execute(['u' => $idUtilisateur]);
        return array_map(fn(array $r) => new Proposition($r), $stmt->fetchAll());
    }

    public function hasPending(int $idAnnonce, int $idUtilisateur): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM proposition
                                    WHERE idAnnonce = :a AND idUtilisateur = :u AND statut = 'en attente'");
        $stmt->execute(['a' => $idAnnonce, 'u' => $idUtilisateur]);
        return (bool) $stmt->fetchColumn();
    }

    /** Ajoute la proposition et prévient le propriétaire (même transaction). */
    public function add(Proposition $p): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO proposition (idAnnonce, idUtilisateur, offre, message)
                                VALUES (:a, :u, :offre, :msg)')
                     ->execute([
                         'a'     => $p->getIdAnnonce(),
                         'u'     => $p->getIdUtilisateur(),
                         'offre' => $p->getOffre(),
                         'msg'   => $p->getMessage(),
                     ]);
            $id = (int) $this->db->lastInsertId();

            $annonce = $this->annonceInfo($p->getIdAnnonce());
            (new NotificationCRUD())->notify($annonce['idUtilisateur'], 'nouvelle_proposition', $p->getIdAnnonce(), $annonce['titre']);

            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Refus par le propriétaire et notification à l'auteur (même transaction). */
    public function refuse(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE proposition SET statut = 'refusée'
                                        WHERE idProposition = :id AND statut = 'en attente'");
            $stmt->execute(['id' => $id]);

            // rowCount() = 1 seulement si elle était en attente : pas de notification en double.
            $p = $stmt->rowCount() === 1 ? $this->find($id) : null;
            if ($p !== null) {
                $annonce = $this->annonceInfo($p->getIdAnnonce());
                (new NotificationCRUD())->notify($p->getIdUtilisateur(), 'proposition_refusee', $p->getIdAnnonce(), $annonce['titre']);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function accept(Proposition $p): void
    {
        $this->db->beginTransaction();
        try {
            // Auteurs des autres propositions en attente, refusées automatiquement ; FOR UPDATE verrouille ces lignes.
            $autres = $this->db->prepare("SELECT DISTINCT idUtilisateur FROM proposition
                                          WHERE idAnnonce = :a AND idProposition <> :id AND statut = 'en attente'
                                          FOR UPDATE");
            $autres->execute(['a' => $p->getIdAnnonce(), 'id' => $p->getIdProposition()]);
            $refuses = array_map('intval', $autres->fetchAll(PDO::FETCH_COLUMN));

            $this->db->prepare("UPDATE proposition SET statut = 'acceptée' WHERE idProposition = :id")
                     ->execute(['id' => $p->getIdProposition()]);
            $this->db->prepare("UPDATE proposition SET statut = 'refusée'
                                WHERE idAnnonce = :a AND idProposition <> :id AND statut = 'en attente'")
                     ->execute(['a' => $p->getIdAnnonce(), 'id' => $p->getIdProposition()]);
            $this->db->prepare("UPDATE annonce SET statut = 'échangée' WHERE idAnnonce = :a")
                     ->execute(['a' => $p->getIdAnnonce()]);

            // Même transaction : tout est enregistré, ou rien.
            $titre = $this->annonceInfo($p->getIdAnnonce())['titre'];
            $notifications = new NotificationCRUD();
            $notifications->notify($p->getIdUtilisateur(), 'proposition_acceptee', $p->getIdAnnonce(), $titre);
            foreach ($refuses as $idAuteur) {
                if ($idAuteur !== $p->getIdUtilisateur()) {
                    $notifications->notify($idAuteur, 'proposition_refusee', $p->getIdAnnonce(), $titre);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM proposition WHERE idProposition = :id')->execute(['id' => $id]);
    }

    /** Propriétaire et titre d'une annonce (pour la notification). */
    private function annonceInfo(int $idAnnonce): array
    {
        $stmt = $this->db->prepare('SELECT idUtilisateur, titre FROM annonce WHERE idAnnonce = :a');
        $stmt->execute(['a' => $idAnnonce]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new \RuntimeException('Annonce introuvable.');
        }
        return ['idUtilisateur' => (int) $row['idUtilisateur'], 'titre' => (string) $row['titre']];
    }
}
