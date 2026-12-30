<!DOCTYPE html>
<html lang="fr">
<head><?php require __DIR__ . '/partials/head.php'; ?></head>
<body>
<?php if (APP_AREA === 'backoffice' && is_admin()): ?>
<div class="app-shell admin-app-shell">
<div class="admin-shell">
 <aside class="admin-sidebar">
  <a class="admin-brand" href="index.php?page=admin"><span class="brand-mark">T</span><span>Ta3m Bledi<small>Administration</small></span></a>
  <nav class="admin-nav" aria-label="Navigation administrative">
   <a class="<?= $currentPage === 'admin' ? 'active' : '' ?>" href="index.php?page=admin">◫ <span>Tableau de bord</span></a>
   <a class="<?= $currentPage === 'admin-ateliers' ? 'active' : '' ?>" href="index.php?page=admin-ateliers">▦ <span>Ateliers</span></a>
   <a class="<?= $currentPage === 'admin-calendrier' ? 'active' : '' ?>" href="index.php?page=admin-calendrier">▣ <span>Calendrier</span></a>
   <a class="<?= $currentPage === 'admin-inscriptions' ? 'active' : '' ?>" href="index.php?page=admin-inscriptions">☷ <span>Inscriptions</span></a>
  </nav>
  <div class="sidebar-bottom"><a href="<?= e(FRONT_OFFICE_URL) ?>" target="_blank" rel="noopener">↗ <span>Voir le Front Office</span></a><form method="post" action="index.php?page=logout" class="sidebar-logout-form"><?= csrf_field() ?><button type="submit">⇥ <span>Déconnexion</span></button></form></div>
 </aside>
 <div class="admin-main">
  <header class="admin-topbar"><button class="sidebar-toggle" type="button" aria-label="Ouvrir le menu">☰</button><span><?= e($pageTitle) ?></span><div class="admin-profile"><span class="profile-dot"><?= e(mb_strtoupper(mb_substr((string) current_user()['name'], 0, 1))) ?></span><span><?= e(current_user()['name']) ?><small>Administrateur</small></span></div></header>
  <?php if ($message = flash('success')): ?><div class="container alert success"><?= e($message) ?></div><?php endif; ?>
  <?php if ($message = flash('error')): ?><div class="container alert error"><?= e($message) ?></div><?php endif; ?>
  <main><?= $content ?></main>
  <footer class="admin-footer">Ta3m Bledi · Gestion des ateliers agricoles</footer>
 </div>
</div>
</div>
<?php else: ?>
<div class="app-shell">
 <?php require __DIR__ . '/partials/header.php'; ?>
 <?php if ($message = flash('success')): ?><div class="container alert success"><?= e($message) ?></div><?php endif; ?>
 <?php if ($message = flash('error')): ?><div class="container alert error"><?= e($message) ?></div><?php endif; ?>
 <main><?= $content ?></main>
 <?php require __DIR__ . '/partials/footer.php'; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
