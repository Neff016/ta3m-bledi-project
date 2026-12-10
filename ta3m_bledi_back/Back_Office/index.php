<?php
declare(strict_types=1);
// Même session que le site Taam Bledi : seul un compte ADMIN du site ouvre ce Back Office
session_start();
define('APP_AREA', 'backoffice');
define('APP_BASE', '../Shared/');
define('ASSET_BASE', '../public/');
// URLs absolues des deux espaces (dossiers frères dans htdocs).
$projectsRootUrl = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/'))), '/\\');
if ($projectsRootUrl === '.') { $projectsRootUrl = ''; }
if (!defined('FRONT_OFFICE_URL')) define('FRONT_OFFICE_URL', $projectsRootUrl . '/ta3m_bledi_front/Front_Office/index.php');
if (!defined('BACK_OFFICE_URL')) define('BACK_OFFICE_URL', $projectsRootUrl . '/ta3m_bledi_back/Back_Office/index.php');
// Site Taam Bledi : dossier View/ (ex : /ta3m-bledi-project/View/)
if (!defined('SITE_URL')) define('SITE_URL', $projectsRootUrl . '/View/');
if (!defined('SITE_DIR')) define('SITE_DIR', dirname(__DIR__, 2));
require_once __DIR__ . '/../Shared/app/bootstrap.php';

// Connexion, inscription et déconnexion : celles du site (un seul compte pour tout le site)
$versSite = ['login' => 'FrontOffice/connexion.php', 'register' => 'FrontOffice/inscription.php', 'logout' => 'FrontOffice/deconnexion.php'];
if (isset($versSite[$_GET['page'] ?? ''])) {
    redirect(site_url($versSite[$_GET['page']]));
}

$routes = [
    'GET login' => [AuthController::class, 'loginForm'],
    'POST login' => [AuthController::class, 'login'],
    'GET logout' => [AuthController::class, 'logout'],
    'GET admin' => [AdminController::class, 'dashboard'],
    'GET admin-ateliers' => [AdminController::class, 'workshops'],
    'POST admin-atelier-save' => [AdminController::class, 'saveWorkshop'],
    'POST admin-atelier-delete' => [AdminController::class, 'deleteWorkshop'],
    'GET admin-calendrier' => [AdminController::class, 'calendar'],
    'GET admin-inscriptions' => [AdminController::class, 'registrations'],
    'GET admin-inscriptions-export' => [AdminController::class, 'exportRegistrations'],
    'POST admin-inscription-delete' => [AdminController::class, 'deleteRegistration'],
];
$key = ($_SERVER['REQUEST_METHOD'] ?? 'GET') . ' ' . ($_GET['page'] ?? 'admin');
if (!isset($routes[$key])) {
    http_response_code(404);
    (new WorkshopController())->notFound();
    exit;
}
[$class, $action] = $routes[$key];
$controller = new $class();
$controller->$action();
