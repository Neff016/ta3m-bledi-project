
<?php

/*
 * Configuration de la connexion à la base de données
 * Projet : Taam Bledi
 */

class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {

                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=ta3m_bledi;charset=utf8mb4',
                    'root',
                    '',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );

            } catch (PDOException $e) {

                die('Erreur de connexion à la base de données : '
                    . $e->getMessage());
            }
        }

        return self::$pdo;
    }
}
