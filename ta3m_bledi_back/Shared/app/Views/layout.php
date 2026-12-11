<?php
/*
 * Back Office Ateliers affiché dans le Back Office Taam Bledi (SB Admin, même menu de gauche).
 * Les liens relatifs du menu commun (dashboard.php, css/…, vendor/…) sont rendus absolus vers View/BackOffice/,
 * pour que les liens du module (index.php?page=…) continuent de marcher.
 */
$dossierBO = site_url('BackOffice/');
$absolus = function (string $html) use ($dossierBO): string {
    return preg_replace_callback('/\b(href|src)="(?!https?:|\/|#|mailto:|javascript:|data:)([^"]+)"/', function ($m) use ($dossierBO) {
        return $m[1] . '="' . $dossierBO . $m[2] . '"';
    }, $html);
};
$titrePage = preg_replace('/^Ta3m Bledi \| /', '', (string) $pageTitle) . ' (Ateliers)';
$boActif   = '../../ta3m_bledi_back/Back_Office/index.php?page=' . $currentPage;

ob_start();
require SITE_DIR . '/View/BackOffice/partials/boHaut.php';
$haut = $absolus(ob_get_clean());
$haut = str_replace('</head>', '    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Marcellus&display=swap" rel="stylesheet">' . "\n"
                             . '    <link href="' . e(ASSET_BASE) . 'assets/css/ateliers-integre.css" rel="stylesheet">' . "\n</head>", $haut);
echo $haut;
?>
<div class="at-zone at-bo">
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <?= $content ?>
</div>
<?php
ob_start();
require SITE_DIR . '/View/BackOffice/partials/boBas.php';
echo $absolus(ob_get_clean());
require __DIR__ . '/partials/scripts.php';
