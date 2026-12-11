<?php
declare(strict_types=1);

define('APP_ENTRY', true);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $sessionLifetime) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl = rtrim($scriptDirectory, '/');
define('APP_BASE_URL', ($baseUrl === '' ? '' : $baseUrl) . '/');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Politique de sécurité du contenu : scripts et images du site, polices Google, cartes OpenStreetMap.
// 'unsafe-inline' : nécessaire pour les petits scripts communs du site (mode sombre, menu).
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com; "
     . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://unpkg.com; "
     . "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https:; "
     . "connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

require_once __DIR__ . '/Controller/AuthGuard.php';
require_once __DIR__ . '/Controller/PlantationController.php';
require_once __DIR__ . '/Controller/SuiviController.php';

$action = (string) ($_GET['action'] ?? 'home');

switch ($action) {
    case 'dashboard':
        $userId = requireLogin();
        (new PlantationController())->dashboard($userId);
        break;

    case 'plantations':
        $userId = requireLogin();
        (new PlantationController())->index($userId);
        break;

    case 'plantation_show':
        $userId = requireLogin();
        (new PlantationController())->show((int) ($_GET['id'] ?? 0), $userId);
        break;

    case 'plantation_report':
        $userId = requireLogin();
        (new PlantationController())->generateReport((int) ($_GET['id'] ?? 0), $userId);
        break;

    case 'suivis':
        $userId = requireLogin();
        (new SuiviController())->index($userId);
        break;

    case 'plantation_create':
        $userId = requireLogin();
        (new PlantationController())->form(null, $userId);
        break;

    case 'plantation_update':
        $userId = requireLogin();
        (new PlantationController())->form((int) ($_GET['id'] ?? 0), $userId);
        break;

    case 'plantation_delete':
        $userId = requireLogin();
        (new PlantationController())->delete($userId);
        break;

    case 'suivi_create':
        $userId = requireLogin();
        (new SuiviController())->form(null, $userId);
        break;

    case 'suivi_update':
        $userId = requireLogin();
        (new SuiviController())->form((int) ($_GET['id'] ?? 0), $userId);
        break;

    case 'suivi_delete':
        $userId = requireLogin();
        (new SuiviController())->delete($userId);
        break;

    case 'admin':
        requireAdmin();
        header('Location: ' . APP_BASE_URL . 'index.php?action=admin_plantations');
        exit;

    case 'admin_plantations':
        requireAdmin();
        (new PlantationController())->adminIndex();
        break;

    case 'admin_plantation_show':
        requireAdmin();
        (new PlantationController())->adminShow((int) ($_GET['id'] ?? 0));
        break;

    case 'admin_plantation_report':
        requireAdmin();
        (new PlantationController())->adminGenerateReport((int) ($_GET['id'] ?? 0));
        break;

    case 'admin_plantation_edit':
    case 'admin_plantation_update':
        requireAdmin();
        (new PlantationController())->adminUpdate();
        break;

    case 'admin_plantation_delete':
        requireAdmin();
        (new PlantationController())->adminDeletePlantation();
        break;

    case 'admin_suivis':
        requireAdmin();
        (new SuiviController())->adminIndex();
        break;

    case 'admin_suivi_edit':
    case 'admin_suivi_update':
        requireAdmin();
        (new SuiviController())->adminUpdate();
        break;

    case 'admin_suivi_delete':
        requireAdmin();
        (new SuiviController())->adminDelete();
        break;

    case 'home':
        header('Location: ' . APP_BASE_URL . 'index.php?action=dashboard');
        exit;

    default:
        http_response_code(404);
        echo '404 - Page not found';
}
