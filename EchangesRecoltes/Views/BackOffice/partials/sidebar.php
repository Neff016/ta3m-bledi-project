<?php
/**
 * Menu de l'administration : sections, compteurs et carte de l'administrateur connecté.
 * data-tip = infobulle affichée par admin.js quand le menu est réduit aux icônes.
 * @var string $currentPage @var ?array $user @var int $nbSignalees @var int $nbEnAttente
 */
$sections = [
    t('admin.nav_overview') => [
        'admin' => ['icon' => 'dashboard', 'label' => t('admin.dashboard')],
    ],
    t('admin.nav_manage') => [
        'admin-annonces'     => ['icon' => 'listings', 'label' => t('nav.listings')],
        'admin-propositions' => ['icon' => 'exchange', 'label' => t('admin.all_proposals'),
            'count' => $nbEnAttente, 'countText' => t('admin.pending_badge', ['n' => $nbEnAttente])],
    ],
    t('admin.nav_moderation') => [
        'admin-signalements' => ['icon' => 'flag', 'label' => t('field.reports'), 'alert' => true,
            'count' => $nbSignalees, 'countText' => t('admin.reported_badge', ['n' => $nbSignalees])],
    ],
    t('admin.nav_community') => [
        'admin-membres' => ['icon' => 'members', 'label' => t('admin.members')],
    ],
];
$nomAdmin = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
        <a class="brand" href="<?= e(url('admin')) ?>">
            <img src="<?= e(asset('Views/BackOffice/assets/img/logo-128.png')) ?>" alt="<?= e(t('site.logo_alt')) ?>" width="44" height="44">
            <span class="brand-text"><strong><?= e(t('site.name')) ?></strong><small><?= e(t('admin.title')) ?></small></span>
        </a>
        <button class="icon-btn sidebar-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="true"
                aria-label="<?= e(t('admin.nav_collapse')) ?>" data-tip="<?= e(t('admin.nav_collapse')) ?>"
                data-collapse="<?= e(t('admin.nav_collapse')) ?>" data-expand="<?= e(t('admin.nav_expand')) ?>"><?= icon('collapse') ?></button>
        <button class="icon-btn sidebar-close" type="button" data-menu-close aria-label="<?= e(t('admin.close')) ?>"><?= icon('close') ?></button>
    </div>
    <nav class="menu" aria-label="<?= e(t('admin.nav_label')) ?>">
        <?php foreach ($sections as $titre => $liens): ?>
            <div class="menu-section">
                <p class="menu-title"><span><?= e($titre) ?></span></p>
                <?php foreach ($liens as $page => $m): $n = $m['count'] ?? 0; ?>
                    <a href="<?= e(url($page)) ?>" data-tip="<?= e($m['label'] . ($n > 0 ? "\n" . $m['countText'] : '')) ?>"<?= $currentPage === $page ? ' class="active" aria-current="page"' : '' ?>>
                        <?= icon($m['icon']) ?> <span class="menu-label"><?= e($m['label']) ?></span>
                        <?php if ($n > 0): ?>
                            <span class="count<?= empty($m['alert']) ? '' : ' count-alert' ?>" title="<?= e($m['countText']) ?>"><span aria-hidden="true"><?= $n > 99 ? '99+' : $n ?></span><span class="sr-only"><?= e($m['countText']) ?></span></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot menu">
        <div class="user-card" data-tip="<?= e($nomAdmin . "\n" . t('admin.role')) ?>">
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nomAdmin, 0, 1))) ?></span>
            <span class="user-card-text"><strong><?= e($nomAdmin) ?></strong><small><?= e(t('admin.role')) ?></small></span>
        </div>
        <a href="<?= e(Config::siteBase()) ?>/View/BackOffice/dashboard.php" data-tip="Back Office Taam Bledi"><?= icon('dashboard') ?> <span class="menu-label">Back Office Taam Bledi</span></a>
        <a href="<?= e(url('annonces')) ?>" data-tip="<?= e(t('admin.see_site')) ?>"><?= icon('site') ?> <span class="menu-label"><?= e(t('admin.see_site')) ?></span></a>
    </div>
</aside>
<div class="overlay" data-menu-close></div>
