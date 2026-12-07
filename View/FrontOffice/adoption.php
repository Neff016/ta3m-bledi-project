<?php
/*
 * Endpoint AJAX pour l'adoption de graines (page services.html)
 * GET  ?action=me                 -> { loggedIn, id } de l'utilisateur connecté
 * GET  ?action=prix&name=...      -> prix unitaire de la variété (fixé par l'admin)
 * POST  variety + quantite        -> enregistre les points fidélité et renvoie le code promo
 *
 * Règle métier : 5 points fidélité par achat (adoption).
 * Bonus : à partir de 10 points cumulés, l'utilisateur peut utiliser
 *         une promotion de 10 % sur son prochain achat.
 */
require_once __DIR__ . '/../../Config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$pdo = config::getConnexion();

// Table des points fidélité (créée automatiquement si absente)
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS utilisateur_points (
       id INT AUTO_INCREMENT PRIMARY KEY,
       idUtilisateur INT NOT NULL,
       points INT NOT NULL,
       motif VARCHAR(255) NOT NULL,
       dateAttribution DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
       INDEX idx_up_user (idUtilisateur)
     ) ENGINE=InnoDB"
);

$action = $_GET['action'] ?? '';

// ----- Utilisateur connecté -----
if ($action === 'me') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['loggedIn' => false]);
    } else {
        echo json_encode(['loggedIn' => true, 'id' => (int) $_SESSION['user_id']]);
    }
    exit;
}

// ----- Prix d'une variété (saisi par l'admin dans le back office) -----
if ($action === 'prix') {
    $name = trim($_GET['name'] ?? '');
    $stmt = $pdo->prepare('SELECT name, price FROM varieties WHERE name = ? LIMIT 1');
    $stmt->execute([$name]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'erreur' => 'Variété introuvable.']);
        exit;
    }
    echo json_encode(['ok' => true, 'name' => $row['name'], 'price' => (float) $row['price']]);
    exit;
}

// ----- Adoption : attribution des points -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'erreur' => 'Connexion requise.']);
        exit;
    }

    $idUser   = (int) $_SESSION['user_id'];
    $variety  = trim($_POST['variety'] ?? '');
    $quantite = (int) ($_POST['quantite'] ?? 0);

    if ($variety === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => 'Variété manquante.']);
        exit;
    }
    if ($quantite < 1 || $quantite > 50) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => 'Nombre de grains invalide (1 à 50).']);
        exit;
    }

    // Prix réel depuis le backend (jamais depuis le client)
    $stmt = $pdo->prepare('SELECT price FROM varieties WHERE name = ? LIMIT 1');
    $stmt->execute([$variety]);
    $price = $stmt->fetchColumn();
    if ($price === false) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'erreur' => 'Variété introuvable.']);
        exit;
    }

    $pointsGagnes = 5;   // 5 points fidélité par achat
    $total        = (float) $price * $quantite;

    $stmt = $pdo->prepare(
        'INSERT INTO utilisateur_points (idUtilisateur, points, motif) VALUES (?, ?, ?)'
    );
    $stmt->execute([
        $idUser,
        $pointsGagnes,
        "Adoption de {$quantite} graine(s) de {$variety}",
    ]);

    // Total de points fidélité de l'utilisateur
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM utilisateur_points WHERE idUtilisateur = ?');
    $stmt->execute([$idUser]);
    $totalPoints = (int) $stmt->fetchColumn();

    // Code promo affiché dans le QR code
    $code = 'TAAM-' . $idUser . '-' . strtoupper(substr(md5($variety . $idUser . time()), 0, 6));

    echo json_encode([
        'ok'             => true,
        'pointsGagnes'   => $pointsGagnes,
        'totalPoints'    => $totalPoints,
        'total'          => $total,
        'code'           => $code,
        'promoEligible'  => $totalPoints >= 10,   // 10 points = 10 % sur le prochain achat
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'erreur' => 'Requête invalide.']);
