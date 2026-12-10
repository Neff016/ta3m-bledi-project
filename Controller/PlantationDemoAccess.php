<?php
declare(strict_types=1);

final class PlantationDemoAccess
{
    public static function requireLocalDemo(): void
    {
        $header = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $host = strtolower((string) parse_url('http://' . $header, PHP_URL_HOST));
        $host = trim($host, '[]');
        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        $enabled = getenv('APP_ENV') === 'local'
            && getenv('PLANTATION_DEMO_LOCAL') === '1'
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            && in_array($remoteAddress, ['127.0.0.1', '::1'], true);

        if (!$enabled) {
            http_response_code(404);
            exit('Démonstration Plantation/Suivi désactivée.');
        }
    }
}
