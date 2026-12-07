<?php
declare(strict_types=1);

final class PlantationDemoDatabase
{
    public const USER_ID = 1;
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $user = getenv('PLANTATION_DEMO_DB_USER');
            $password = getenv('PLANTATION_DEMO_DB_PASSWORD');

            self::$pdo = new PDO(
                'mysql:host=localhost;dbname=ta3m_bledi_demo;charset=utf8mb4',
                $user === false || $user === '' ? 'root' : $user,
                $password === false ? '' : $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return self::$pdo;
    }
}
