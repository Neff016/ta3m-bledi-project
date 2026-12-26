<?php
/** Page du module « Échanges de récoltes » avec l'en-tête, le menu et le pied de page du site Taam Bledi.
 *  @var string $content @var string $lang @var string $dir @var string $jsTexts */
$siteAssets = fn(string $f) => e(Config::siteBase() . '/View/FrontOffice/assets/' . $f);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="utf-8">
    <script>/* mode sombre avant l'affichage (voir assets/js/outils-site.js du site) */try{if(localStorage.getItem("taam.theme")==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}}catch(e){}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? t('site.module')) ?> - Taam Bledi</title>
    <link href="<?= $siteAssets('img/favicon.png') ?>" rel="icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Marcellus&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= $siteAssets('vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= $siteAssets('vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
    <link href="<?= $siteAssets('css/main.css') ?>" rel="stylesheet">
    <link href="<?= $siteAssets('css/outils-site.css') ?>" rel="stylesheet">
    <!-- Styles du module, limités au contenu de la page (classe .er-zone) -->
    <link rel="stylesheet" href="<?= e(asset('Views/FrontOffice/assets/css/style-integre.css')) ?>">
    <?php if ($dir === 'rtl'): ?>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&amp;display=swap">
        <link rel="stylesheet" href="<?= e(asset('Views/FrontOffice/assets/css/rtl-integre.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('Views/FrontOffice/assets/css/echanges-integre.css')) ?>">
</head>
<body class="echanges-page">
<?php require __DIR__ . '/partials/site-header.php'; ?>
<!-- notranslate : le module affiche déjà la bonne langue (FR / EN / AR), le site ne le retraduit pas -->
<main class="main" id="contenu">
    <!-- Titre de page comme sur le reste du site -->
    <div class="page-title dark-background" style="background-image: url(<?= $siteAssets('img/page-title-bg.webp') ?>);">
        <div class="container position-relative">
            <h1 class="notranslate"><?= e($title ?? t('site.module')) ?></h1>
            <?php if (($currentPage ?? '') === 'annonces'): ?>
                <p class="notranslate"><?= e(t('listing.hero_text')) ?></p>
            <?php endif; ?>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="<?= e(Config::siteBase()) ?>/View/FrontOffice/index.html">Accueil</a></li>
                    <?php if (($currentPage ?? '') !== 'annonces'): ?>
                        <li><a href="<?= e(url('annonces')) ?>">Échanges</a></li>
                    <?php endif; ?>
                    <li class="current notranslate"><?= e($title ?? t('site.module')) ?></li>
                </ol>
            </nav>
            <?php if (($currentPage ?? '') === 'annonces'): ?>
                <a class="btn er-titre-btn notranslate" href="<?= e(url('annonce-create')) ?>">+ <?= e(t('listing.publish')) ?></a>
            <?php endif; ?>
        </div>
    </div>
    <!-- notranslate : le module affiche déjà la bonne langue (FR / EN / AR), le site ne le retraduit pas -->
    <section class="section er-zone notranslate">
        <div class="container er-contenu">
            <?php require __DIR__ . '/partials/flash.php'; ?>
            <?= $content ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/site-footer.php'; ?>
<script type="application/json" id="i18n"><?= $jsTexts ?></script>
<script src="<?= $siteAssets('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<!-- Langue FR/EN/AR, mode sombre, notifications, recherche : les mêmes que sur tout le site -->
<script src="<?= $siteAssets('js/outils-site.js') ?>"></script>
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
<script src="<?= e(asset('Views/FrontOffice/assets/js/app.js')) ?>"></script>
</body>
</html>
