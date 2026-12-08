<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
requireAdmin();

require_once __DIR__ . '/../../Controller/PlantationController.php';
require_once __DIR__ . '/../../Controller/SuiviController.php';

$plantations = new PlantationController();
$suivis = new SuiviController();
$action = (string) ($_GET['action'] ?? 'admin_plantations');

switch ($action) {
    case 'admin':
        header('Location: plantations.php?action=admin_plantations');
        exit;
    case 'admin_plantations':
        $plantations->adminIndex();
        break;
    case 'admin_plantation_show':
        $plantations->adminShow((int) ($_GET['id'] ?? 0));
        break;
    case 'admin_plantation_report':
        $plantations->adminGenerateReport((int) ($_GET['id'] ?? 0));
        break;
    case 'admin_plantation_edit':
    case 'admin_plantation_update':
        $plantations->adminUpdate();
        break;
    case 'admin_plantation_delete':
        $plantations->adminDeletePlantation();
        break;
    case 'admin_suivis':
        $suivis->adminIndex();
        break;
    case 'admin_suivi_edit':
    case 'admin_suivi_update':
        $suivis->adminUpdate();
        break;
    case 'admin_suivi_delete':
        $suivis->adminDelete();
        break;
    default:
        http_response_code(404);
        echo 'Page introuvable.';
}
