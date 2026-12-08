<?php
declare(strict_types=1);

require_once __DIR__ . '/Controller/PlantationDemoAccess.php';
PlantationDemoAccess::requireLocalDemo();

define('APP_ENTRY', true);
define('PLANTATION_DEMO_MODE', true);
define('PLANTATION_DEMO_ADMIN_MODE', true);

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl = rtrim($scriptDirectory, '/');
define('APP_BASE_URL', ($baseUrl === '' ? '' : $baseUrl) . '/');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Controller/PlantationController.php';
require_once __DIR__ . '/Controller/SuiviController.php';

$action = (string) ($_GET['action'] ?? 'admin_plantations');

switch ($action) {
    case 'admin_plantations':
        (new PlantationController())->adminIndex();
        break;
    case 'admin_plantation_show':
        (new PlantationController())->adminShow((int) ($_GET['id'] ?? 0));
        break;
    case 'admin_plantation_report':
        (new PlantationController())->adminGenerateReport((int) ($_GET['id'] ?? 0));
        break;
    case 'admin_plantation_edit':
    case 'admin_plantation_update':
        (new PlantationController())->adminUpdate();
        break;
    case 'admin_plantation_delete':
        (new PlantationController())->adminDeletePlantation();
        break;
    case 'admin_suivis':
        (new SuiviController())->adminIndex();
        break;
    case 'admin_suivi_edit':
    case 'admin_suivi_update':
        (new SuiviController())->adminUpdate();
        break;
    case 'admin_suivi_delete':
        (new SuiviController())->adminDelete();
        break;
    default:
        http_response_code(404);
        echo 'Page Plantation/Suivi introuvable.';
}
