<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use Models\Utilisateur;
use PDO;

class UtilisateurCRUD
{
    use ListQuery;

    /** Membre + nombre de ses annonces et de ses propositions. */
    private const SELECT = 'SELECT u.*,
                   (SELECT COUNT(*) FROM annonce a WHERE a.idUtilisateur = u.idUtilisateur) AS nbAnnonces,
                   (SELECT COUNT(*) FROM proposition p WHERE p.idUtilisateur = u.idUtilisateur) AS nbPropositions
            FROM utilisateur u';

    /** Tris autorisés (liste blanche) : paramètre « tri » => expression SQL. */
    private const TRIS = [
        'nom'          => "CONCAT(u.prenom, ' ', u.nom)",
        'email'        => 'u.email',
        'ville'        => 'u.ville',
        'role'         => 'CAST(u.role AS CHAR)',
        'annonces'     => 'nbAnnonces',
        'propositions' => 'nbPropositions',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    public function find(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE idUtilisateur = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Utilisateur($row) : null;
    }

    /** Comme find(), avec nbAnnonces et nbPropositions (administration). */
    public function findWithCounts(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE u.idUtilisateur = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Utilisateur($row) : null;
    }

    /** Membres pour l'administration. Filtre : q (nom, email ou ville) ; tri et sens. */
    public function search(array $f, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $where = " WHERE (CONCAT(u.prenom, ' ', u.nom) LIKE :q1 OR CONCAT(u.nom, ' ', u.prenom) LIKE :q2
                             OR u.email LIKE :q3 OR u.ville LIKE :q4)";
            $params = array_fill_keys(['q1', 'q2', 'q3', 'q4'], '%' . self::escapeLike($f['q']) . '%');
        }
        return $this->paginate(self::SELECT, 'utilisateur u', $where,
            self::orderBy($f, self::TRIS, self::TRIS['nom'], 'u.idUtilisateur'),
            $params, $page, $perPage, fn(array $r) => new Utilisateur($r));
    }

    /** @return Utilisateur[] */
    public function all(): array
    {
        $rows = $this->db->query('SELECT * FROM utilisateur ORDER BY role DESC, prenom')->fetchAll();
        return array_map(fn(array $r) => new Utilisateur($r), $rows);
    }
}
