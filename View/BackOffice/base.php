<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
requireAdmin();
$backOfficeAssets = (defined('APP_BASE_URL') ? APP_BASE_URL : '../../') . 'View/BackOffice/';
$frontOfficeAssets = (defined('APP_BASE_URL') ? APP_BASE_URL : '../../') . 'View/FrontOffice/';

// Quand ce gabarit est affiché depuis index.php (racine, module Plantation), les liens relatifs du menu
// (listeTerrains.php, ../../Tunisie2050/…) ne mènent nulle part : on les rend absolus vers View/BackOffice/.
if (defined('APP_BASE_URL') && !defined('BO_LIENS_ABSOLUS')) {
    define('BO_LIENS_ABSOLUS', true);
    ob_start(function (string $html) use ($backOfficeAssets): string {
        return preg_replace_callback('/\\b(href|src)="(?!https?:|\\/|#|mailto:|javascript:|data:|index\\.php|uploads\\/)([^"]+)"/', function ($m) use ($backOfficeAssets) {
            return $m[1] . '="' . $backOfficeAssets . $m[2] . '"';
        }, $html);
    });
}
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$action    = (string) ($_GET['action'] ?? '');
$titrePage = str_contains($action, 'suivi') ? 'Suivis' : 'Plantations';
$boActif   = '../../index.php?action=' . (str_contains($action, 'suivi') ? 'admin_suivis' : 'admin_plantations');
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>',
    '    <link href="' . $frontOfficeAssets . 'assets/css/plantation-module.css" rel="stylesheet">' . "\n"
  . '    <link href="' . $frontOfficeAssets . 'assets/css/plantations.css" rel="stylesheet">' . "\n"
  . '    <script src="' . $frontOfficeAssets . 'assets/js/plantation-validation.js" defer></script>' . "\n</head>", ob_get_clean());
?>
                    <div class="plantation-module">
                        <?= $content ?? '' ?>
                    </div>
<?php require __DIR__ . '/partials/boBas.php'; ?>
