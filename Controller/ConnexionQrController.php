<?php
/*
 * Controller : connexion par QR code (comme WhatsApp Web)
 *  1) l'ordinateur crée une demande et affiche un QR code (jeton aléatoire, valable 2 minutes)
 *  2) le téléphone scanne le QR code ; l'utilisateur s'y connecte (code reçu sur Gmail / iCloud, mot de passe…)
 *     puis appuie sur « Autoriser »
 *  3) l'ordinateur, qui interroge le serveur toutes les 2 secondes, ouvre la session de ce compte
 * Règles : usage unique, 2 minutes, seul le navigateur qui a affiché le QR code peut l'utiliser
 * (le jeton est gardé dans SA session), le téléphone peut refuser.
 */
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../Model/ConnexionQr.php';
require_once __DIR__ . '/SecuriteController.php';

class ConnexionQrController
{
    public const DUREE_SECONDES = 120;

    // Crée une demande pour l'ordinateur ; retourne le jeton EN CLAIR (à mettre dans le QR code)
    public function creer(): string
    {
        $jeton = bin2hex(random_bytes(16));
        [$nav, $sys] = SecuriteController::infoNavigateur();
        $demande = new ConnexionQr(hash('sha256', $jeton), date('Y-m-d H:i:s', time() + self::DUREE_SECONDES), $nav, $sys, SecuriteController::ip());
        config::getConnexion()->prepare(
            "INSERT INTO connexion_qr (jeton, statut, navigateur, systeme, ip, dateExpiration)
             VALUES (:j, :s, :n, :sy, :ip, :exp)"
        )->execute(['j' => $demande->getJeton(), 's' => $demande->getStatut(), 'n' => $demande->getNavigateur(),
                    'sy' => $demande->getSysteme(), 'ip' => $demande->getIp(), 'exp' => $demande->getDateExpiration()]);
        // Ménage : les vieilles demandes ne servent plus
        config::getConnexion()->exec("DELETE FROM connexion_qr WHERE dateExpiration < '" . date('Y-m-d H:i:s', time() - 86400) . "'");
        return $jeton;
    }

    // Demande correspondant à un jeton (avec « expiree » = 1 si les 2 minutes sont passées)
    public function getParJeton(string $jeton)
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $jeton)) {
            return false;
        }
        $req = config::getConnexion()->prepare(
            "SELECT q.*, (q.dateExpiration < :maintenant) AS expiree FROM connexion_qr q WHERE q.jeton = :j");
        $req->execute(['j' => hash('sha256', $jeton), 'maintenant' => date('Y-m-d H:i:s')]);
        return $req->fetch();
    }

    // Téléphone : autoriser ou refuser (seulement si la demande attend encore et n'a pas expiré)
    public function repondre(string $jeton, int $idUtilisateur, bool $autoriser): bool
    {
        $req = config::getConnexion()->prepare(
            "UPDATE connexion_qr SET statut = :s, idUtilisateur = :u, dateValidation = :maintenant
             WHERE jeton = :j AND statut = 'EN_ATTENTE' AND dateExpiration >= :maintenant");
        $req->execute(['s' => $autoriser ? 'VALIDEE' : 'REFUSEE', 'u' => $idUtilisateur,
                       'j' => hash('sha256', $jeton), 'maintenant' => date('Y-m-d H:i:s')]);
        return $req->rowCount() === 1;
    }

    // Ordinateur : la demande a été autorisée → on la marque « utilisée » (une seule fois)
    public function consommer(string $jeton): ?int
    {
        $demande = $this->getParJeton($jeton);
        if (!$demande || $demande['statut'] !== 'VALIDEE') {
            return null;
        }
        $req = config::getConnexion()->prepare("UPDATE connexion_qr SET statut = 'UTILISEE' WHERE id = :id AND statut = 'VALIDEE'");
        $req->execute(['id' => $demande['id']]);
        return $req->rowCount() === 1 ? (int) $demande['idUtilisateur'] : null;
    }

    /*
     * Adresse que le TÉLÉPHONE doit ouvrir.
     * « localhost » sur l'ordinateur ne marche pas sur le téléphone : on le remplace par l'adresse IP
     * de l'ordinateur sur le Wi-Fi (le téléphone doit être sur le même Wi-Fi).
     */
    public static function urlPourTelephone(string $page): string
    {
        $schema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $hote   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $nom    = strtolower(preg_replace('/:\d+$/', '', $hote));
        if (in_array($nom, ['localhost', '127.0.0.1', '[::1]'], true)) {
            $port = preg_match('/:(\d+)$/', $hote, $m) ? ':' . $m[1] : '';
            $hote = self::ipReseauLocal() . $port;
        }
        $dossier = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        return $schema . '://' . $hote . $dossier . '/' . $page;
    }

    // IP de l'ordinateur sur le réseau local (192.168.x.x de préférence)
    public static function ipReseauLocal(): string
    {
        $ips = gethostbynamel(gethostname()) ?: [];
        foreach (['192.168.', '10.', '172.'] as $debut) {
            foreach ($ips as $ip) {
                if (str_starts_with($ip, $debut)) {
                    return $ip;
                }
            }
        }
        return 'localhost';
    }
}
