<?php
declare(strict_types=1);
// Même session que le site Taam Bledi : on est connecté partout avec le même compte
session_start();
define('APP_AREA', 'frontoffice');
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
    'GET ateliers' => [WorkshopController::class, 'index'],
    'GET calendrier' => [WorkshopController::class, 'calendar'],
    'GET login' => [AuthController::class, 'loginForm'],
    'POST login' => [AuthController::class, 'login'],
    'GET register' => [AuthController::class, 'registerForm'],
    'POST register' => [AuthController::class, 'register'],
    'GET logout' => [AuthController::class, 'logout'],
    'GET mes-inscriptions' => [RegistrationController::class, 'mine'],
    'POST inscription' => [RegistrationController::class, 'store'],
    'POST annuler-inscription' => [RegistrationController::class, 'cancel'],
];
$key = ($_SERVER['REQUEST_METHOD'] ?? 'GET') . ' ' . ($_GET['page'] ?? 'ateliers');
if (!isset($routes[$key])) {
    http_response_code(404);
    (new WorkshopController())->notFound();
    exit;
}
[$class, $action] = $routes[$key];
$controller = new $class();
$controller->$action();
