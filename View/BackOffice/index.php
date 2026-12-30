<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../../Controller/AuthController.php';
require_once __DIR__ . '/../../Controller/VarietyController.php';
require_once __DIR__ . '/../../Controller/TestimonialController.php';

if (!$pdo instanceof PDO) {
    die('Erreur : connexion à la base de données indisponible.');
}

$auth = new AuthController($pdo);
$variety = new VarietyController($pdo);
$testimonial = new TestimonialController($pdo);

$page = $_GET['page'] ?? (isset($_SESSION['user']) ? 'dashboard' : 'login');
$action = $_GET['action'] ?? '';

switch ($page) {
    case 'login':
        if ($action === 'login') {
            $auth->login();
        } elseif ($action === 'register') {
            $auth->register();
        } elseif ($action === 'setupAdmin') {
            $auth->setupAdmin();
        } else {
            $auth->showLogin();
        }
        break;

    case 'logout':
        $auth->logout();
        break;

    case 'varieties':
        if ($action === 'create') {
            $variety->create();
        } elseif ($action === 'update') {
            $variety->update();
        } elseif ($action === 'delete') {
            $variety->delete();
        } else {
            $variety->list();
        }
        break;

    case 'testimonials':
        $testimonial->list();
        break;

    case 'dashboard':
    default:
        $variety->dashboard();
        break;
}
