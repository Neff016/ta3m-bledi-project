
<?php

// Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Chargement de la configuration
require_once __DIR__ . '/../../Config/config.php';

// Chargement des contrôleurs
require_once __DIR__ . '/../../Controller/AuthController.php';
require_once __DIR__ . '/../../Controller/VarietyController.php';
require_once __DIR__ . '/../../Controller/TestimonialController.php';

// Récupération de la connexion à la base de données
$pdo = config::getConnexion();

// Vérification de la connexion
if (!$pdo instanceof PDO) {
    die("Erreur : connexion à la base de données indisponible.");
}

// Initialisation des contrôleurs
$auth = new AuthController($pdo);
$variety = new VarietyController($pdo);
$testimonial = new TestimonialController($pdo);

// Récupération des paramètres URL
$page = $_GET['page'] ?? (
    isset($_SESSION['user']) ? 'dashboard' : 'login'
);

$action = $_GET['action'] ?? '';

// Routage des pages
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

        $variety->dashboard();
        break;

    default:

        $variety->dashboard();
        break;
}
