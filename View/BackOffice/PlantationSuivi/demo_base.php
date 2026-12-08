<?php
$assetBase = (defined('APP_BASE_URL') ? APP_BASE_URL : '/') . 'View/FrontOffice/assets/';
$entryPoint = $entryPoint ?? 'plantation-demo-backoffice.php';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Taam Bledi — Back Office', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $assetBase ?>css/plantation-module.css">
    <link rel="stylesheet" href="<?= $assetBase ?>css/plantations.css?v=20261207-1">
</head>
<body class="plantation-module">
<header class="site-header">
    <a class="brand brand-logo-link" href="<?= $entryPoint ?>?action=admin_plantations"><img class="brand-logo" src="<?= $assetBase ?>img/logo.png" alt="Taam Bledi"><span class="brand-context">Back Office</span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Ouvrir la navigation">☰</button>
    <nav class="site-nav" aria-label="Navigation Back Office">
        <a href="<?= $entryPoint ?>?action=admin_plantations">Plantations</a>
        <a href="<?= $entryPoint ?>?action=admin_suivis">Suivis</a>
    </nav>
</header>
<main class="main-content"><?= $content ?? '' ?></main>
<script src="<?= $assetBase ?>js/plantation-app.js"></script>
<script src="<?= $assetBase ?>js/plantation-validation.js?v=20261207-1"></script>
</body>
</html>
