<?php
/**
 * Layout du Back Office Tunisie2050 = layout du Back Office Taam Bledi (SB Admin, même menu de gauche).
 * Variables (fournies par Controller::render) : $title, $currentPage, $content, $flash, $extraScripts
 *
 * <base> : les liens relatifs du menu commun (dashboard.php, css/…, vendor/…) visent View/BackOffice du site ;
 * les liens du module restent corrects car admin_url() et BO_URL donnent des chemins absolus.
 */
$titrePage = preg_replace('/\s*–\s*Tunisie2050 Admin$/u', '', (string) ($title ?? 'Tunisie 2050')) . ' (Tunisie 2050)';
$boActif   = '../../Tunisie2050/index.php?page=admin-' . ($currentPage === 'projection' ? 'projections' : ($currentPage ?: 'dashboard'));
$dossierBO = site_url('BackOffice/');

ob_start();
require dirname(__DIR__, 3) . '/View/BackOffice/partials/boHaut.php';
$haut = ob_get_clean();
// base href + styles du module (icônes LineIcons et correspondance des classes)
$haut = str_replace('<head>', '<head>' . "\n    " . '<base href="' . e($dossierBO) . '">', $haut);
$haut = str_replace('</head>', '    <link href="' . BO_URL . 'assets/css/lineicons.css" rel="stylesheet">' . "\n"
                             . '    <link href="' . BO_URL . 'assets/css/compat-sbadmin.css" rel="stylesheet">' . "\n</head>", $haut);
echo $haut;
?>
<div class="t50-admin">
  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>"><?= e($flash['msg'] ?? $flash['message'] ?? '') ?></div>
  <?php endif; ?>

  <?= $content ?>
</div>
<?php
$jsSupp = [BO_URL . 'assets/js/validation.js'];
require dirname(__DIR__, 3) . '/View/BackOffice/partials/boBas.php';
if (!empty($extraScripts)) {
    echo $extraScripts;
}
