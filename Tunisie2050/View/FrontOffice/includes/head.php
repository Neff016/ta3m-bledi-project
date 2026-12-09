<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
  (function () {
    var d = document.documentElement;
    try {
      var th = localStorage.getItem('taam.theme');
      if (!th) th = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      d.setAttribute('data-theme', th);
      d.setAttribute('data-bs-theme', th);
    } catch (e) {}
  })();
</script>
<title><?= e($pageTitle ?? 'Taam Bledi') ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Marcellus&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= e(site_url('FrontOffice/assets/img/favicon.png')) ?>" rel="icon">

<link id="bs-css" data-ltr="<?= e(site_url('FrontOffice/assets/vendor/bootstrap/css/bootstrap.min.css')) ?>" data-rtl="<?= e(site_url('FrontOffice/assets/vendor/bootstrap/css/bootstrap.rtl.min.css')) ?>"
      href="<?= e(site_url('FrontOffice/assets/vendor/bootstrap/css/')) ?><?= taam_dir() === 'rtl' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' ?>" rel="stylesheet">
<!-- Bootstrap et icônes : mêmes fichiers que le site (dossier View/FrontOffice/assets/vendor) -->
<link href="<?= e(site_url('FrontOffice/assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">

<?php if (!empty($useMap)): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if (!empty($useChart)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>

<link href="<?= FO_URL ?>assets/css/tounes.css" rel="stylesheet">
<link href="<?= FO_URL ?>assets/css/features.css" rel="stylesheet">
<!-- Même en-tête, même menu et même pied de page que le reste du site Taam Bledi -->
<link href="<?= FO_URL ?>assets/css/site-commun.css" rel="stylesheet">
<?php require __DIR__ . '/loader-css.php'; ?>
<script src="<?= FO_URL ?>assets/js/taam-i18n.js"></script>
<script src="<?= FO_URL ?>assets/js/taam-strings.js"></script>
<script src="<?= FO_URL ?>assets/js/taam-content.js"></script>
