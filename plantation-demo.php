<?php
declare(strict_types=1);

require_once __DIR__ . '/Controller/PlantationDemoAccess.php';
PlantationDemoAccess::requireLocalDemo();

define('APP_ENTRY', true);
define('PLANTATION_DEMO_MODE', true);

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl = rtrim($scriptDirectory, '/');
define('APP_BASE_URL', ($baseUrl === '' ? '' : $baseUrl) . '/');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Controller/PlantationController.php';
require_once __DIR__ . '/Controller/SuiviController.php';

$userId = PlantationDemoDatabase::USER_ID;

$action = (string) ($_GET['action'] ?? 'plantations');

switch ($action) {
    case 'plantations':
        (new PlantationController())->index($userId);
        break;
    case 'plantation_show':
        (new PlantationController())->show((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'plantation_report':
        (new PlantationController())->generateReport((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'plantation_create':
        (new PlantationController())->form(null, $userId);
        break;
    case 'plantation_update':
        (new PlantationController())->form((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'plantation_delete':
        (new PlantationController())->delete($userId);
        break;
    case 'suivis':
        (new SuiviController())->index($userId);
        break;
    case 'suivi_create':
        (new SuiviController())->form(null, $userId);
        break;
    case 'suivi_update':
        (new SuiviController())->form((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'suivi_delete':
        (new SuiviController())->delete($userId);
        break;
    default:
        http_response_code(404);
        echo 'Page Plantation/Suivi introuvable.';
}