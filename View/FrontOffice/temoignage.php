<?php
/*
 * Endpoint AJAX pour la page testimonials.html
 * GET  ?action=me        -> { loggedIn, nom } de l'utilisateur connecté
 * GET  ?action=varietes  -> liste des noms de variétés
 * POST                   -> enregistre un témoignage (statut "En attente")
 */
require_once __DIR__ . '/../../Config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$pdo = config::getConnexion();
$action = $_GET['action'] ?? '';

// ----- Utilisateur connecté -----
if ($action === 'me') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['loggedIn' => false]);
    } else {
        echo json_encode([
            'loggedIn' => true,
            'nom'      => trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')),
        ]);
    }
    exit;
}

// ----- Liste des variétés -----
if ($action === 'varietes') {
    $rows = $pdo->query('SELECT name FROM varieties ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($rows);
    exit;
}

// ----- Liste des témoignages à afficher -----
// Tous les "Validé" + les témoignages de l'utilisateur connecté (même "En attente")
if ($action === 'list') {
    $idUser = (int)($_SESSION['user_id'] ?? 0);
    $stmt = $pdo->prepare(
        "SELECT id, author, region, variety_name, rating, status, text, created_at
         FROM testimonials
         WHERE status = 'Validé'" . ($idUser ? " OR author = (SELECT TRIM(CONCAT(COALESCE(prenom,''),' ',COALESCE(nom,''))) FROM utilisateur WHERE id = ?)" : "") . "
         ORDER BY created_at DESC"
    );
    if ($idUser) {
        $stmt->execute([$idUser]);
    } else {
        $stmt->execute();
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['enAttente'] = ($r['status'] !== 'Validé');
    }
    unset($r);
    echo json_encode($rows);
    exit;
}

// ----- Ajout d'un témoignage -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'erreur' => 'Connexion requise.']);
        exit;
    }

    $author      = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
    $region      = trim($_POST['region'] ?? '');
    $variety     = trim($_POST['variety'] ?? '');
    $rating      = (int)($_POST['rating'] ?? 0);
    $text        = trim($_POST['text'] ?? '');

    $erreurs = [];
    if ($region === '')  $erreurs[] = 'La région est obligatoire.';
    if ($variety === '') $erreurs[] = 'La variété concernée est obligatoire.';
    if ($rating < 1 || $rating > 5) $erreurs[] = 'Notez votre expérience de 1 à 5.';
    if (mb_strlen($text) < 20) $erreurs[] = 'Le témoignage doit contenir au moins 20 caractères.';

    if ($erreurs) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreurs' => $erreurs]);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO testimonials (author, region, variety_name, rating, status, text)
         VALUES (?, ?, ?, ?, 'En attente', ?)"
    );
    $stmt->execute([$author, $region, $variety, $rating, $text]);

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'erreur' => 'Requête invalide.']);
