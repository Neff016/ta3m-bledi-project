<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bo_config.php';

$user = $_SESSION['user'] ?? null;
if (!$user || !in_array($user['role'], ['admin', 'farmer'], true)) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}
$roleLabel = $user['role'] === 'admin' ? 'Administrateur' : 'Agriculteur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Taam Bledi – Tableau de bord</title>
<style>
  body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Arial,sans-serif;background:#f4f6fb;color:#16203a}
  header{background:#1b3a9e;color:#fff;padding:18px 32px;display:flex;justify-content:space-between;align-items:center;gap:16px}
  header strong{font-size:1.2rem}
  header form{margin:0}
  header button{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.5);border-radius:8px;padding:8px 16px;font:inherit;cursor:pointer}
  main{max-width:900px;margin:40px auto;padding:0 24px}
  .card{background:#fff;border:1px solid #dde3f1;border-radius:14px;padding:28px}
</style>
</head>
<body>
<header>
  <strong>Taam Bledi · Backoffice</strong>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button type="submit">Se déconnecter</button>
  </form>
</header>
<main>
  <div class="card">
    <h1>Bonjour <!--h($user[?fullname?])--></h1>
    <p>Vous êtes connecté en tant que <strong><!--h($roleLabel)--></strong>.</p>
    <p>Ajoutez ici la gestion des variétés (CRUD) et la liste des témoignages.</p>
  </div>
</main>
</body>
</html>