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
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Marcellus&display=swap" rel="stylesheet">

<link id="bs-css" data-ltr="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" data-rtl="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css"
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/<?= taam_dir() === 'rtl' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' ?>" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<?php if (!empty($useMap)): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if (!empty($useChart)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>

<link href="<?= FO_URL ?>assets/css/tounes.css" rel="stylesheet">
<link href="<?= FO_URL ?>assets/css/features.css" rel="stylesheet">
<?php require __DIR__ . '/loader-css.php'; ?>
<script src="<?= FO_URL ?>assets/js/taam-i18n.js"></script>
<script src="<?= FO_URL ?>assets/js/taam-strings.js"></script>
<script src="<?= FO_URL ?>assets/js/taam-content.js"></script>
