<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
$userId = requireLogin();

require_once __DIR__ . '/../../Controller/PlantationController.php';
require_once __DIR__ . '/../../Controller/SuiviController.php';

$plantations = new PlantationController();
$suivis = new SuiviController();
$action = (string) ($_GET['action'] ?? 'plantations');

switch ($action) {
    case 'dashboard':
        $plantations->dashboard($userId);
        break;
    case 'plantations':
        $plantations->index($userId);
        break;
    case 'plantation_show':
        $plantations->show((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'plantation_report':
        $plantations->generateReport((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'calendar_activity_create':
        $plantations->createCalendarActivity($userId);
        break;
    case 'calendar_activity_update':
        $plantations->updateCalendarActivity($userId);
        break;
    case 'calendar_activity_complete':
        $plantations->completeCalendarActivity($userId);
        break;
    case 'calendar_activity_cancel':
        $plantations->cancelCalendarActivity($userId);
        break;
    case 'suivis':
        $suivis->index($userId);
        break;
    case 'plantation_create':
        $plantations->form(null, $userId);
        break;
    case 'plantation_update':
        $plantations->form((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'plantation_delete':
        $plantations->delete($userId);
        break;
    case 'suivi_create':
        $suivis->form(null, $userId);
        break;
    case 'suivi_update':
        $suivis->form((int) ($_GET['id'] ?? 0), $userId);
        break;
    case 'suivi_delete':
        $suivis->delete($userId);
        break;
    default:
        http_response_code(404);
        echo 'Page introuvable.';
}
