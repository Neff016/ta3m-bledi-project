<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use DateTimeImmutable;
use PDO;

/** Chiffres du tableau de bord de l'administration (lecture seule). */
final class StatistiqueCRUD
{
    private PDO $db;
    private DateTimeImmutable $aujourdhui;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        // Date de la base, comme pour les dates enregistrées.
        $this->aujourdhui = new DateTimeImmutable((string) $this->db->query('SELECT CURDATE()')->fetchColumn());
    }

    /**
     * Mois en cours comparé aux mêmes jours du mois précédent (31 mars : dernier jour de février).
     * @return array{du: string, au: string, annonces: array, propositions: array, signalements: array}
     *         pour chaque table : total, mois (ce mois-ci) et avant (mois précédent)
     */
    public function evolution(): array
    {
        $debut = $this->aujourdhui->modify('first day of this month');
        $debutAvant = $debut->modify('-1 month');
        $jour = min((int) $this->aujourdhui->format('j'), (int) $debutAvant->format('t'));
        $finAvant = $debutAvant->modify('+' . ($jour - 1) . ' days');

        $evolution = ['du' => $debutAvant->format('Y-m-d'), 'au' => $finAvant->format('Y-m-d')];
        $dates = ['annonce' => 'datePublication', 'proposition' => 'dateProposition', 'signalement' => 'dateSignalement'];
        foreach ($dates as $table => $date) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) AS total,
                        SUM($date >= :debut AND $date < :demain) AS mois,
                        SUM($date >= :debutAvant AND $date < :finAvant) AS avant
                 FROM $table"
            );
            $stmt->execute([
                'debut'      => $debut->format('Y-m-d'),
                'demain'     => $this->aujourdhui->modify('+1 day')->format('Y-m-d'),
                'debutAvant' => $debutAvant->format('Y-m-d'),
                'finAvant'   => $finAvant->modify('+1 day')->format('Y-m-d'),
            ]);
            $evolution[$table . 's'] = array_map('intval', $stmt->fetch());
        }
        return $evolution;
    }

    /** Annonces publiées sur les 12 derniers mois, mois vides compris. @return array<string, int> « 2026-12 » => nombre */
    public function annoncesParMois(): array
    {
        $debut = $this->aujourdhui->modify('first day of this month')->modify('-11 months');
        $mois = [];
        for ($i = 0; $i < 12; $i++) {
            $mois[$debut->modify("+$i months")->format('Y-m')] = 0;
        }
        $stmt = $this->db->prepare("SELECT DATE_FORMAT(datePublication, '%Y-%m') AS mois, COUNT(*) AS nb
                                    FROM annonce WHERE datePublication >= :debut AND datePublication < :fin
                                    GROUP BY mois");
        $stmt->execute(['debut' => $debut->format('Y-m-d'), 'fin' => $debut->modify('+12 months')->format('Y-m-d')]);
        return array_replace($mois, array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR)));
    }

    /** @return array<string, int> catégorie => nombre d'annonces */
    public function annoncesParCategorie(): array
    {
        return $this->compter('SELECT categorie, COUNT(*) FROM annonce GROUP BY categorie');
    }

    /** @return array<string, int> statut => nombre de propositions */
    public function propositionsParStatut(): array
    {
        return $this->compter('SELECT statut, COUNT(*) FROM proposition GROUP BY statut');
    }

    /** Lieux où l'on publie le plus, tous statuts confondus. @return array<string, int> lieu => nombre d'annonces */
    public function topLocalisations(int $limit = 5): array
    {
        $stmt = $this->db->prepare('SELECT MIN(TRIM(localisation)) AS lieu, COUNT(*) AS nb FROM annonce
                                    GROUP BY TRIM(localisation) ORDER BY nb DESC, lieu LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** Derniers signalements. @return list<array{idAnnonce: int, titre: string, idUtilisateur: int, nom: string, date: string}> */
    public function derniersSignalements(int $limit = 5): array
    {
        $stmt = $this->db->prepare("SELECT s.idAnnonce, a.titre, s.idUtilisateur,
                                           CONCAT(u.prenom, ' ', u.nom) AS nom, s.dateSignalement AS date
                                    FROM signalement s
                                    INNER JOIN annonce a     ON a.idAnnonce     = s.idAnnonce
                                    INNER JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
                                    ORDER BY s.dateSignalement DESC, s.idAnnonce DESC, s.idUtilisateur LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, int> */
    private function compter(string $sql): array
    {
        return array_map('intval', $this->db->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR));
    }
}
