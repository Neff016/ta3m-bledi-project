<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
Config::startSession();
require __DIR__ . '/Controllers/helpers.php';
require __DIR__ . '/includes/lang.php';   // langue du visiteur (fr, ar, en) et fonction t()

// En-têtes de sécurité envoyés avec chaque page
header('X-Content-Type-Options: nosniff');   // le navigateur ne devine pas le type des fichiers
header('X-Frame-Options: DENY');             // interdit d'afficher le site dans une iframe (clickjacking)
header('Referrer-Policy: same-origin');      // n'envoie pas l'URL de nos pages aux autres sites

// Chargement automatique : Models\Annonce -> Models/Annonce.php.
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Composer (Dompdf) est facultatif : sans vendor/, seuls les exports PDF sont indisponibles.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

$routes = require __DIR__ . '/Controllers/routes.php';

// Refuse ?page[]=x.
$page = $_GET['page'] ?? 'annonces';
if (!is_string($page)) {
    $page = '';
}

try {
    if (!isset($routes[$page])) {
        (new Controllers\FrontOffice\ErrorController())->notFound();
    } else {
        [$controller, $method] = $routes[$page];
        (new $controller())->$method();
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo config('debug') ? '<pre>' . e((string) $e) . '</pre>' : e(t('error.generic'));
}
