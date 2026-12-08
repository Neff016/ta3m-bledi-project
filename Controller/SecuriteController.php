<?php
/*
 * Controller : Centre de sécurité du compte
 *  - journal de toutes les tentatives de connexion (réussies et échouées)
 *  - appareils reconnus (cookie aléatoire, on ne garde que son hash)
 *  - règle : après 5 mots de passe faux à la suite, le compte est verrouillé 15 minutes
 *  - règle : une connexion depuis un nouvel appareil envoie un email d'alerte
 */
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../Model/JournalConnexion.php';
require_once __DIR__ . '/../Model/Appareil.php';

class SecuriteController
{
    public const ECHECS_MAX      = 5;
    public const MINUTES_VERROU  = 15;
    public const COOKIE_APPAREIL = 'tb_appareil';
    public const METHODES = [
        'MOT_DE_PASSE' => ['Mot de passe', 'bi-key'],
        'CLE_ACCES'    => ['Face ID / clé d’accès', 'bi-fingerprint'],
        'CODE_EMAIL'   => ['Code reçu par email', 'bi-envelope-check'],
        'QR_CODE'      => ['QR code (téléphone)', 'bi-qr-code-scan'],
        'GOOGLE'       => ['Google', 'bi-google'],
        'APPLE'        => ['Apple', 'bi-apple'],
    ];
    public const MOTIFS = [
        'MOT_DE_PASSE_INCORRECT' => 'Mot de passe incorrect',
        'EMAIL_INCONNU'          => 'Email inconnu',
        'COMPTE_VERROUILLE'      => 'Compte verrouillé (trop d’essais)',
        'COMPTE_BLOQUE'          => 'Compte bloqué par l’administrateur',
        'COMPTE_SUPPRIME'        => 'Compte supprimé',
        'ECHEC_FOURNISSEUR'      => 'Refus ou erreur du fournisseur',
        'CODE_INCORRECT'         => 'Code email incorrect ou expiré',
    ];

    /* =========================================================
     *  APPAREIL ET NAVIGATEUR
     * ========================================================= */

    // Lit (ou crée) le cookie de l'appareil ; retourne son empreinte (hash SHA-256)
    public static function empreinteAppareil(): string
    {
        $valeur = $_COOKIE[self::COOKIE_APPAREIL] ?? '';
        if (!preg_match('/^[a-f0-9]{64}$/', $valeur)) {
            $valeur = bin2hex(random_bytes(32));
            if (!headers_sent()) {
                setcookie(self::COOKIE_APPAREIL, $valeur, [
                    'expires' => time() + 400 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
                    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                ]);
            }
            $_COOKIE[self::COOKIE_APPAREIL] = $valeur;
        }
        return hash('sha256', $valeur);
    }

    // [navigateur, système] à partir du User-Agent
    public static function infoNavigateur(?string $ua = null): array
    {
        $ua ??= $_SERVER['HTTP_USER_AGENT'] ?? '';
        $navigateur = 'Navigateur inconnu';
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox/' => 'Firefox',
                  'Chrome/' => 'Chrome', 'CriOS' => 'Chrome', 'Safari/' => 'Safari'] as $cle => $nom) {
            if (stripos($ua, $cle) !== false) {
                $navigateur = $nom;
                break;
            }
        }
        $systeme = 'Système inconnu';
        foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows',
                  'Mac OS X' => 'Mac', 'Macintosh' => 'Mac', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'] as $cle => $nom) {
            if (stripos($ua, $cle) !== false) {
                $systeme = $nom;
                break;
            }
        }
        return [$navigateur, $systeme];
    }

    public static function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return $ip && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }

    // Adresse IP masquée pour l'affichage : 197.15.xxx.xxx
    public static function ipMasquee(?string $ip): string
    {
        if (!$ip) {
            return '—';
        }
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return 'cet ordinateur (localhost)';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $p = explode('.', $ip);
            return $p[0] . '.' . $p[1] . '.xxx.xxx';
        }
        return implode(':', array_slice(explode(':', $ip), 0, 3)) . ':…';
    }

    /* =========================================================
     *  VERROUILLAGE APRÈS 5 ÉCHECS
     * ========================================================= */

    // Minutes restantes si le compte est verrouillé, sinon 0
    public static function minutesVerrou(array $user): int
    {
        if (empty($user['verrouilleJusqua'])) {
            return 0;
        }
        $reste = strtotime($user['verrouilleJusqua']) - time();
        return $reste > 0 ? (int) ceil($reste / 60) : 0;
    }

    /* =========================================================
     *  JOURNAL
     * ========================================================= */

    public function journaliser(JournalConnexion $j): void
    {
        $sql = "INSERT INTO journal_connexion (idUtilisateur, emailSaisi, methode, reussie, motif, ip, navigateur, systeme, nouvelAppareil)
                VALUES (:u, :e, :m, :r, :motif, :ip, :nav, :sys, :na)";
        config::getConnexion()->prepare($sql)->execute([
            'u' => $j->getIdUtilisateur(), 'e' => $j->getEmailSaisi(), 'm' => $j->getMethode(),
            'r' => $j->isReussie() ? 1 : 0, 'motif' => $j->getMotif(), 'ip' => $j->getIp(),
            'nav' => $j->getNavigateur(), 'sys' => $j->getSysteme(), 'na' => $j->isNouvelAppareil() ? 1 : 0,
        ]);
    }

    /**
     * Connexion refusée. Pour un mot de passe faux, le compteur augmente ;
     * au 5e échec à la suite, le compte est verrouillé 15 minutes et le titulaire est prévenu par email.
     * Retourne le message à afficher.
     */
    public function enregistrerEchec(?array $user, string $email, string $methode, string $motif, string $messageParDefaut): string
    {
        [$nav, $sys] = self::infoNavigateur();
        $this->journaliser(new JournalConnexion($user ? (int) $user['id'] : null, mb_substr($email, 0, 100), $methode,
                                                false, $motif, self::ip(), $nav, $sys));
        if (!$user || $motif !== 'MOT_DE_PASSE_INCORRECT') {
            return $messageParDefaut;
        }
        $echecs = (int) $user['echecsConnexion'] + 1;
        if ($echecs >= self::ECHECS_MAX) {
            config::getConnexion()->prepare(
                "UPDATE utilisateur SET echecsConnexion = 0, verrouilleJusqua = :fin WHERE id = :id"
            )->execute(['fin' => date('Y-m-d H:i:s', time() + self::MINUTES_VERROU * 60), 'id' => $user['id']]);
            require_once __DIR__ . '/MailHelper.php';
            envoyerAlerteVerrouillage($user['email'], $user['prenom'], self::ECHECS_MAX, self::MINUTES_VERROU);
            return 'Trop de mots de passe incorrects : par sécurité, ce compte est verrouillé pendant '
                 . self::MINUTES_VERROU . ' minutes.';
        }
        config::getConnexion()->prepare("UPDATE utilisateur SET echecsConnexion = :n WHERE id = :id")
            ->execute(['n' => $echecs, 'id' => $user['id']]);
        return $messageParDefaut;
    }

    /**
     * Connexion acceptée : remet le compteur à zéro, reconnaît l'appareil,
     * envoie une alerte si c'est un nouvel appareil (sauf pour le tout premier).
     * Retourne true si l'appareil est nouveau.
     */
    public function enregistrerReussite(array $user, string $methode): bool
    {
        $id = (int) $user['id'];
        config::getConnexion()->prepare("UPDATE utilisateur SET echecsConnexion = 0, verrouilleJusqua = NULL WHERE id = :id")
            ->execute(['id' => $id]);

        [$nav, $sys] = self::infoNavigateur();
        $empreinte = self::empreinteAppareil();
        $nom = mb_substr("$nav sur $sys", 0, 80);
        $req = config::getConnexion()->prepare("SELECT id FROM appareil WHERE idUtilisateur = :u AND empreinte = :e");
        $req->execute(['u' => $id, 'e' => $empreinte]);
        $existant = $req->fetchColumn();

        $nouveau = false;
        if ($existant) {
            config::getConnexion()->prepare(
                "UPDATE appareil SET derniereConnexion = NOW(), derniereIp = :ip, nom = :n WHERE id = :id"
            )->execute(['ip' => self::ip(), 'n' => $nom, 'id' => $existant]);
        } else {
            $dejaDesAppareils = $this->nombreAppareils($id) > 0;
            $this->ajouterAppareil(new Appareil($id, $empreinte, $nom, self::ip()));
            $nouveau = $dejaDesAppareils;               // le tout premier appareil n'est pas « suspect »
            if ($nouveau) {
                require_once __DIR__ . '/MailHelper.php';
                envoyerAlerteNouvelAppareil($user['email'], $user['prenom'], $nom, self::ipMasquee(self::ip()),
                                            self::METHODES[$methode][0] ?? $methode);
            }
        }
        $this->journaliser(new JournalConnexion($id, $user['email'], $methode, true, null, self::ip(), $nav, $sys, $nouveau));
        return $nouveau;
    }

    // Journal d'un utilisateur ($filtre : '', 'reussies' ou 'echecs')
    public function journal(int $idUtilisateur, string $filtre = '', int $limite = 30): array
    {
        $sql = "SELECT * FROM journal_connexion WHERE idUtilisateur = :u";
        if ($filtre === 'reussies') {
            $sql .= " AND reussie = 1";
        } elseif ($filtre === 'echecs') {
            $sql .= " AND reussie = 0";
        }
        $req = config::getConnexion()->prepare($sql . " ORDER BY dateConnexion DESC, id DESC LIMIT " . max(1, min(200, $limite)));
        $req->execute(['u' => $idUtilisateur]);
        return $req->fetchAll();
    }

    public function compterEchecsRecents(int $idUtilisateur, int $jours = 30): int
    {
        $req = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM journal_connexion WHERE idUtilisateur = :u AND reussie = 0 AND dateConnexion >= :d");
        $req->execute(['u' => $idUtilisateur, 'd' => date('Y-m-d H:i:s', strtotime("-$jours days"))]);
        return (int) $req->fetchColumn();
    }

    /* =========================================================
     *  APPAREILS
     * ========================================================= */

    public function ajouterAppareil(Appareil $a): void
    {
        config::getConnexion()->prepare(
            "INSERT INTO appareil (idUtilisateur, empreinte, nom, derniereIp) VALUES (:u, :e, :n, :ip)"
        )->execute(['u' => $a->getIdUtilisateur(), 'e' => $a->getEmpreinte(), 'n' => $a->getNom(), 'ip' => $a->getDerniereIp()]);
    }

    public function appareils(int $idUtilisateur): array
    {
        $req = config::getConnexion()->prepare("SELECT * FROM appareil WHERE idUtilisateur = :u ORDER BY derniereConnexion DESC");
        $req->execute(['u' => $idUtilisateur]);
        return $req->fetchAll();
    }

    public function nombreAppareils(int $idUtilisateur): int
    {
        $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM appareil WHERE idUtilisateur = :u");
        $req->execute(['u' => $idUtilisateur]);
        return (int) $req->fetchColumn();
    }

    // Retire un appareil (sa prochaine connexion déclenchera une nouvelle alerte). Pas l'appareil actuel.
    public function retirerAppareil(int $id, int $idUtilisateur): bool
    {
        $req = config::getConnexion()->prepare(
            "DELETE FROM appareil WHERE id = :id AND idUtilisateur = :u AND empreinte <> :e");
        $req->execute(['id' => $id, 'u' => $idUtilisateur, 'e' => self::empreinteAppareil()]);
        return $req->rowCount() > 0;
    }

    // « Déconnecter tous les autres appareils » : oublie tous les appareils sauf celui-ci
    // et renouvelle le jeton de session (toute autre session encore ouverte est fermée).
    public function retirerAutresAppareils(int $idUtilisateur): int
    {
        $req = config::getConnexion()->prepare("DELETE FROM appareil WHERE idUtilisateur = :u AND empreinte <> :e");
        $req->execute(['u' => $idUtilisateur, 'e' => self::empreinteAppareil()]);
        return $req->rowCount();
    }

    /* =========================================================
     *  BACK OFFICE
     * ========================================================= */

    public function journalGlobal(string $filtre = '', string $recherche = '', int $limite = 100): array
    {
        $sql = "SELECT j.*, u.prenom, u.nom, u.email FROM journal_connexion j LEFT JOIN utilisateur u ON u.id = j.idUtilisateur WHERE 1 = 1";
        $params = [];
        if ($filtre === 'reussies') {
            $sql .= " AND j.reussie = 1";
        } elseif ($filtre === 'echecs') {
            $sql .= " AND j.reussie = 0";
        } elseif ($filtre === 'nouveaux') {
            $sql .= " AND j.nouvelAppareil = 1";
        }
        if ($recherche !== '') {
            $sql .= " AND (j.emailSaisi LIKE :q OR u.nom LIKE :q OR u.prenom LIKE :q)";
            $params['q'] = '%' . $recherche . '%';
        }
        $req = config::getConnexion()->prepare($sql . " ORDER BY j.dateConnexion DESC, j.id DESC LIMIT " . max(1, min(500, $limite)));
        $req->execute($params);
        return $req->fetchAll();
    }

    public function comptesVerrouilles(): array
    {
        $req = config::getConnexion()->prepare(
            "SELECT id, nom, prenom, email, verrouilleJusqua FROM utilisateur WHERE verrouilleJusqua > :maintenant ORDER BY verrouilleJusqua");
        $req->execute(['maintenant' => date('Y-m-d H:i:s')]);
        return $req->fetchAll();
    }

    public function deverrouiller(int $idUtilisateur): bool
    {
        $req = config::getConnexion()->prepare("UPDATE utilisateur SET verrouilleJusqua = NULL, echecsConnexion = 0 WHERE id = :id");
        $req->execute(['id' => $idUtilisateur]);
        return $req->rowCount() > 0;
    }

    public function statistiques(): array
    {
        $depuis = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $pdo = config::getConnexion();
        $compter = function (string $condition) use ($pdo, $depuis): int {
            $req = $pdo->prepare("SELECT COUNT(*) FROM journal_connexion WHERE dateConnexion >= :d AND $condition");
            $req->execute(['d' => $depuis]);
            return (int) $req->fetchColumn();
        };
        return ['reussies' => $compter('reussie = 1'), 'echecs' => $compter('reussie = 0'),
                'nouveaux' => $compter('nouvelAppareil = 1'), 'verrouilles' => count($this->comptesVerrouilles())];
    }
}
