<?php
// Back Office : même haut et bas de page que le Back Office Taam Bledi (voir layout-backoffice.php)
if (APP_AREA === 'backoffice') {
    require __DIR__ . '/layout-backoffice.php';
    return;
}
/* Page du module Ateliers avec l'en-tête, le menu et le pied de page du site Taam Bledi */
$vendor = fn(string $f) => e(site_url('FrontOffice/assets/' . $f));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js du site) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(preg_replace('/^Ta3m Bledi \| /', '', (string) $pageTitle)) ?> - Taam Bledi</title>
    <link href="<?= $vendor('img/favicon.png') ?>" rel="icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Marcellus&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= $vendor('vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= $vendor('vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
    <link href="<?= $vendor('css/main.css') ?>" rel="stylesheet">
    <link href="<?= $vendor('css/outils-site.css') ?>" rel="stylesheet">
    <!-- Styles du module, limités au contenu de la page -->
    <link href="<?= e(ASSET_BASE) ?>assets/css/style.css" rel="stylesheet">
    <style>
      .ub-menu-avatar{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#2f5d45;color:#fff;font-size:.8rem;font-weight:700;margin-inline-end:6px}
      .navmenu .dropdown ul a{justify-content:flex-start}
      .header .logo img{max-height:120px}
    </style>
</head>
<body class="ateliers-page">
<?php require SITE_DIR . '/View/FrontOffice/partials/entete.php'; ?>
<main class="main at-zone">
    <?php if ($message = flash('success')): ?><div class="container alert success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="container alert error"><?= e($message) ?></div><?php endif; ?>
    <?= $content ?>
</main>
<?php require SITE_DIR . '/View/FrontOffice/partials/pied.php'; ?>
<script src="<?= $vendor('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<!-- Langue FR/EN/AR, mode sombre, notifications : les mêmes que sur tout le site -->
<script src="<?= $vendor('js/outils-site.js') ?>"></script>
<script>
  // Menu du site : bouton mobile + sous-menus (comme main.js du site)
  (function () {
    var bouton = document.querySelector('.mobile-nav-toggle');
    if (bouton) bouton.addEventListener('click', function () {
      document.body.classList.toggle('mobile-nav-active');
      bouton.classList.toggle('bi-list'); bouton.classList.toggle('bi-x');
    });
    document.querySelectorAll('.navmenu .toggle-dropdown').forEach(function (fleche) {
      fleche.addEventListener('click', function (ev) {
        ev.preventDefault();
        fleche.parentNode.classList.toggle('active');
        fleche.parentNode.nextElementSibling.classList.toggle('dropdown-active');
        ev.stopImmediatePropagation();
      });
    });
  })();
</script>
<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
