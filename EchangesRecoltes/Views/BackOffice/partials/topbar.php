<?php
/**
 * Barre supérieure : menu mobile, fil d'Ariane, titre, langue et compte de l'administrateur.
 * @var string $title @var ?array $user @var string $currentPage @var array<int, array{label: string, url: string}> $parents
 */
$nom = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
?>
<header class="topbar">
    <button class="icon-btn menu-btn" type="button" data-menu-open aria-controls="sidebar" aria-expanded="false" aria-label="<?= e(t('admin.menu')) ?>"><?= icon('menu') ?></button>
    <div class="topbar-title">
        <nav aria-label="<?= e(t('admin.breadcrumb')) ?>">
            <ol class="breadcrumb">
                <li><a href="<?= e(url('admin')) ?>"><?= e(t('admin.title')) ?></a></li>
                <?php foreach ($parents as $p): ?>
                    <li><a href="<?= e($p['url']) ?>"><?= e($p['label']) ?></a></li>
                <?php endforeach; ?>
                <li aria-current="page"><?= e($title) ?></li>
            </ol>
        </nav>
        <h1><?= e($title) ?></h1>
    </div>
    <?php require __DIR__ . '/../../shared/lang_switch.php'; ?>
    <details class="user-menu">
        <summary aria-label="<?= e(t('admin.account')) ?>">
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nom, 0, 1))) ?></span>
            <span class="user-name"><?= e($nom) ?></span>
        </summary>
        <div class="dropdown">
            <p class="who"><strong><?= e($nom) ?></strong><span class="muted"><?= e(t_value('role', $user['role'] ?? '')) ?></span></p>
            <form method="post" action="<?= e(url('logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= icon('logout') ?> <?= e(t('auth.logout')) ?></button>
            </form>
        </div>
    </details>
</header>
