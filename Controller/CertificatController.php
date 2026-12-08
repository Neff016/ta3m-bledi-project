<?php
/*
 * Controller : Certificats de badges vérifiables
 *  - un certificat par badge obtenu (Attribution 1 → 0..1 Certificat), créé à la première demande
 *  - un code unique de 12 caractères, imprimé et encodé dans un QR code
 *  - page publique verifierCertificat.php?code=… : authentique, révoqué ou suspendu
 *  - règle : si l'admin retire le badge (ou supprime le badge), le certificat devient « révoqué »
 */
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../Model/Certificat.php';

class CertificatController
{
    // Sans 0/O ni 1/I pour éviter les erreurs de lecture
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function nouveauCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 12; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM certificat WHERE code = :c");
            $req->execute(['c' => $code]);
        } while ($req->fetchColumn() > 0);
        return $code;
    }

    // Affichage lisible : ABCD-EFGH-JKLM
    public static function formater(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    // Saisie de l'utilisateur → code normalisé (majuscules, sans tirets ni espaces) ou null si le format est faux
    public static function normaliser(string $saisie): ?string
    {
        $code = strtoupper(preg_replace('/[\s\-]/', '', $saisie));
        return preg_match('/^[' . self::ALPHABET . ']{12}$/', $code) ? $code : null;
    }

    /* ---------------- Création ---------------- */

    /**
     * Certificat d'un badge obtenu par l'utilisateur (créé s'il n'existe pas encore).
     * Retourne la ligne du certificat, ou false si l'attribution n'appartient pas à cet utilisateur.
     */
    public function obtenir(int $idAttribution, int $idUtilisateur)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM certificat WHERE idAttribution = :a AND idUtilisateur = :u");
        $req->execute(['a' => $idAttribution, 'u' => $idUtilisateur]);
        if ($certificat = $req->fetch()) {
            return $certificat;
        }
        $req = config::getConnexion()->prepare(
            "SELECT ub.id, ub.dateAttribution, b.nom AS badgeNom, b.points, u.prenom, u.nom
             FROM utilisateur_badge ub JOIN badge b ON b.id = ub.idBadge JOIN utilisateur u ON u.id = ub.idUtilisateur
             WHERE ub.id = :a AND ub.idUtilisateur = :u AND u.statut = 'ACTIF'");
        $req->execute(['a' => $idAttribution, 'u' => $idUtilisateur]);
        $a = $req->fetch();
        if (!$a) {
            return false;
        }
        $this->ajouter(new Certificat(self::nouveauCode(), (int) $a['id'], $idUtilisateur, trim($a['prenom'] . ' ' . $a['nom']),
                                      $a['badgeNom'], (int) $a['points'], $a['dateAttribution']));
        return $this->obtenir($idAttribution, $idUtilisateur);
    }

    public function ajouter(Certificat $c): void
    {
        config::getConnexion()->prepare(
            "INSERT INTO certificat (code, idAttribution, idUtilisateur, titulaire, badgeNom, badgePoints, dateObtention)
             VALUES (:code, :a, :u, :t, :b, :p, :d)"
        )->execute(['code' => $c->getCode(), 'a' => $c->getIdAttribution(), 'u' => $c->getIdUtilisateur(),
                    't' => $c->getTitulaire(), 'b' => $c->getBadgeNom(), 'p' => $c->getBadgePoints(), 'd' => $c->getDateObtention()]);
    }

    /* ---------------- Lecture ---------------- */

    // Pour la page publique : le certificat + le statut du compte du titulaire
    public function getParCode(string $code)
    {
        $req = config::getConnexion()->prepare(
            "SELECT c.*, u.statut AS statutTitulaire FROM certificat c LEFT JOIN utilisateur u ON u.id = c.idUtilisateur WHERE c.code = :c");
        $req->execute(['c' => $code]);
        return $req->fetch();
    }

    // VALIDE, REVOQUE (badge retiré) ou SUSPENDU (compte du titulaire supprimé ou bloqué)
    public static function statut(array $c): string
    {
        if ((int) $c['revoque'] === 1) {
            return 'REVOQUE';
        }
        if (in_array($c['statutTitulaire'] ?? 'ACTIF', ['SUPPRIME', 'BLOQUE'], true) || $c['idUtilisateur'] === null) {
            return 'SUSPENDU';
        }
        return 'VALIDE';
    }

    // Certificats d'un utilisateur, indexés par attribution (page « Mes badges »)
    public function parAttribution(int $idUtilisateur): array
    {
        $req = config::getConnexion()->prepare("SELECT * FROM certificat WHERE idUtilisateur = :u AND idAttribution IS NOT NULL");
        $req->execute(['u' => $idUtilisateur]);
        $resultat = [];
        foreach ($req->fetchAll() as $c) {
            $resultat[(int) $c['idAttribution']] = $c;
        }
        return $resultat;
    }

    // Back Office : certificats révoqués (les plus récents d'abord)
    public function listRevoques(int $limite = 20): array
    {
        $req = config::getConnexion()->prepare("SELECT * FROM certificat WHERE revoque = 1 ORDER BY dateRevocation DESC LIMIT :n");
        $req->bindValue('n', $limite, PDO::PARAM_INT);
        $req->execute();
        return $req->fetchAll();
    }

    /* ---------------- Révocation (règle métier) ---------------- */

    public function revoquerAttribution(int $idAttribution, string $motif): void
    {
        config::getConnexion()->prepare(
            "UPDATE certificat SET revoque = 1, dateRevocation = NOW(), motifRevocation = :m WHERE idAttribution = :a AND revoque = 0"
        )->execute(['m' => mb_substr($motif, 0, 255), 'a' => $idAttribution]);
    }

    public function revoquerBadge(int $idBadge, string $motif): void
    {
        config::getConnexion()->prepare(
            "UPDATE certificat SET revoque = 1, dateRevocation = NOW(), motifRevocation = :m
             WHERE revoque = 0 AND idAttribution IN (SELECT id FROM utilisateur_badge WHERE idBadge = :b)"
        )->execute(['m' => mb_substr($motif, 0, 255), 'b' => $idBadge]);
    }
}
