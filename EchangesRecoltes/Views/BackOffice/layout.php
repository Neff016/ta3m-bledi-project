<?php
/*
 * Back Office « Échanges de récoltes » affiché DANS le Back Office Taam Bledi (SB Admin, même menu de gauche,
 * même barre du haut, même cloche). Les liens relatifs du menu commun (dashboard.php, css/…, vendor/…) sont rendus
 * absolus vers View/BackOffice/, pour que les liens du module (index.php?page=…) continuent de marcher.
 * @var string $content @var string $title @var string $currentPage @var array $parents @var array $scripts
 */
$dossierBO = Config::siteBase() . '/View/BackOffice/';
$absolus = function (string $html) use ($dossierBO): string {
    return preg_replace_callback('/\b(href|src)="(?!https?:|\/|#|mailto:|javascript:|data:)([^"]+)"/', function ($m) use ($dossierBO) {
        return $m[1] . '="' . $dossierBO . $m[2] . '"';
    }, $html);
};

// Variables attendues par partials/boHaut.php du site
$titrePage = $title . ' (Échanges)';
$boActif   = '../../EchangesRecoltes/index.php?page=' . ($currentPage === 'admin-annonce' ? 'admin-annonces' : ($currentPage === 'admin-membre' ? 'admin-membres' : $currentPage));

ob_start();
require __DIR__ . '/../../../View/BackOffice/partials/boHaut.php';
$haut = $absolus(ob_get_clean());
$haut = str_replace('</head>', '    <link href="' . e(asset('Views/BackOffice/assets/css/admin-integre.css')) . '" rel="stylesheet">' . "\n</head>", $haut);
echo $haut;
?>
<div class="er-bo">
    <div class="er-entete">
        <nav aria-label="<?= e(t('admin.breadcrumb')) ?>">
            <ol class="breadcrumb">
                <li><a href="<?= e(url('admin')) ?>">Échanges de récoltes</a></li>
                <?php foreach ($parents as $p): ?>
                    <li><a href="<?= e($p['url']) ?>"><?= e($p['label']) ?></a></li>
                <?php endforeach; ?>
                <?php if ($currentPage !== 'admin'): ?><li aria-current="page"><?= e($title) ?></li><?php endif; ?>
            </ol>
        </nav>
        <h1 class="h3 text-gray-800"><?= e($title) ?></h1>
    </div>
    <?php /* data-confirm → data-er-confirm : la fenêtre de confirmation du module remplace le confirm() du site */ ?>
    <?= str_replace(' data-confirm=', ' data-er-confirm=', $content) ?>
    <?php require __DIR__ . '/partials/toasts-integre.php'; ?>
    <?php require __DIR__ . '/partials/confirm-integre.php'; ?>
</div>
<?php
ob_start();
require __DIR__ . '/../../../View/BackOffice/partials/boBas.php';
echo str_replace(['</body>', '</html>'], '', $absolus(ob_get_clean()));   // fermées après nos scripts
?>
<script src="<?= e(asset('Views/BackOffice/assets/js/admin-integre.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $script): /* fichiers demandés par la page (graphiques du tableau de bord) */ ?>
<script src="<?= e(asset('Views/BackOffice/assets/js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
