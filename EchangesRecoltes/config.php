<?php
declare(strict_types=1);

final class Config
{
    // Réglages généraux de l'application
    private const SETTINGS = [
        'per_page'         => 9,      // annonces par page
        'report_threshold' => 3,      // nombre de signalements avant qu'une annonce devienne « signalée »
        'units'            => ['kg', 'g', 'pièce', 'botte', 'litre', 'sachet'],
        'categories'       => ['graines', 'fruits', 'légumes', 'herbes'],
    ];

    private static ?PDO $pdo = null;
    private static ?PDO $pdoSite = null;

    /** Adresse du site Taam Bledi, par ex. « /ta3m-bledi-project » (le module est dans le sous-dossier EchangesRecoltes). */
    public static function siteBase(): string
    {
        $dossier = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'), 2));
        return rtrim($dossier, '/');
    }

    /** Connexion à la base du site (ta3m_bledi) : sert seulement à lire le compte connecté. */
    public static function getConnexionSite(): PDO
    {
        if (self::$pdoSite === null) {
            $dsn = 'mysql:host=' . self::env('DB_HOST', 'localhost')
                 . ';port=' . self::env('DB_PORT', '3306')
                 . ';dbname=' . self::env('SITE_DB_NAME', 'ta3m_bledi')
                 . ';charset=utf8mb4';
            self::$pdoSite = new PDO($dsn, self::env('DB_USER', 'root'), self::env('DB_PASS', ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdoSite;
    }

    // Variable d'environnement, sinon valeur par défaut.
    private static function env(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        // debug : activé en local, désactivé en ligne avec APP_DEBUG=0
        if ($key === 'debug') {
            return self::env('APP_DEBUG', '1') === '1';
        }
        // dev_login : activé en local, désactivé en ligne avec APP_DEV_LOGIN=0
        if ($key === 'dev_login') {
            // Intégré au site Taam Bledi : on se connecte avec le compte du site, donc désactivé par défaut.
            return self::env('APP_DEV_LOGIN', '0') === '1';
        }
        return self::SETTINGS[$key] ?? $default;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,         // jusqu'à la fermeture du navigateur
            'path'     => '/',       // tout le site
            'domain'   => '',        // domaine actuel
            'secure'   => $isHttps,  // jamais envoyé en clair si HTTPS
            'httponly' => true,      // inaccessible à JavaScript (XSS)
            'samesite' => 'Lax',     // pas envoyé depuis un autre site (CSRF)
        ]);

        ini_set('session.use_strict_mode', '1'); // Refuse un identifiant de session inventé.
        session_start();
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . self::env('DB_HOST', 'localhost')
                 . ';port=' . self::env('DB_PORT', '3306')
                 . ';dbname=' . self::env('DB_NAME', 'racines_de_demain')
                 . ';charset=utf8mb4';
            try {
                self::$pdo = new PDO($dsn, self::env('DB_USER', 'root'), self::env('DB_PASS', ''), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // erreurs SQL = exceptions
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // tableaux associatifs
                    PDO::ATTR_EMULATE_PREPARES   => false,                    // vraies requêtes préparées
                ]);
            } catch (PDOException $e) {
                error_log($e->getMessage());
                throw new RuntimeException('Connexion à la base de données impossible.', 0, $e);
            }
        }
        return self::$pdo;
    }
}
