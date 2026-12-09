<?php
/*
 * En-tête de Tunisie2050 = en-tête du site Taam Bledi (même logo, même menu, même compte).
 * Les liens du site pointent vers View/FrontOffice/ ; « Tunisie 2050 » est un menu déroulant
 * avec les pages du module. Sous le menu : la barre d'outils du module (recherche, langue, thème…).
 */
$currentPage = $currentPage ?? '';
$site = fn(string $page) => e(site_url('FrontOffice/' . $page));
$pagesModule = [
    'tounes'    => ['bi-geo-alt', 'Régions', ''],
    'carte'     => ['bi-map', 'Carte interactive', 'nav.carte'],
    'cultures'  => ['bi-exclamation-triangle', 'Cultures menacées', 'nav.cultures'],
    'decouvrir' => ['bi-flower2', 'Découvrir les cultures', 'nav.decouvrir'],
    'comparer'  => ['bi-thermometer-sun', "Avant · Aujourd'hui · 2050", 'nav.comparer'],
    'missions'  => ['bi-trophy', 'Missions', 'nav.missions'],
    'profil'    => ['bi-person-badge', 'Mon parcours 2050', ''],
];
$connecte = !empty($_SESSION['user_id']);
$prenom   = (string) ($_SESSION['prenom'] ?? '');
$estAdmin = strtoupper((string) ($_SESSION['role'] ?? '')) === 'ADMIN';
?>
<header id="header" class="header d-flex align-items-center position-relative">
  <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

    <a href="<?= $site('index.html') ?>" class="logo d-flex align-items-center">
      <img src="<?= $site('assets/img/logo.png') ?>" alt="Taam Bledi">
    </a>

    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="<?= $site('index.html') ?>">Home</a></li>
        <li><a href="<?= $site('about.html') ?>">About Us</a></li>
        <li class="dropdown"><a href="#"><span>Produits et Témoignages</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= $site('services.html') ?>">Produits</a></li>
            <li><a href="<?= $site('testimonials.html') ?>">Témoignages</a></li>
          </ul>
        </li>
        <li><a href="<?= $site('blog.html') ?>">Blog</a></li>
        <li class="dropdown"><a href="#" class="active"><span>Tunisie 2050</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <?php foreach ($pagesModule as $cle => [$icone, $libelle, $i18n]): ?>
              <li><a href="<?= e(url(['page' => $cle])) ?>" class="<?= $currentPage === $cle ? 'active' : '' ?>"><i class="bi <?= $icone ?>"></i> <span<?= $i18n ? ' data-i18n="' . $i18n . '"' : '' ?>><?= e($libelle) ?></span></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="dropdown"><a href="#"><span>Terrains &amp; Récoltes</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= $site('tableauDeBord.php') ?>">Tableau de bord</a></li>
            <li><a href="<?= $site('mesTerrains.php') ?>">Mes terrains</a></li>
            <li><a href="<?= $site('terrainsCommunaute.php') ?>">Terrains de la communauté</a></li>
            <li><a href="<?= $site('mesRecoltes.php') ?>">Mes récoltes</a></li>
            <li><a href="<?= $site('recommandation.php') ?>">Recommandation IA</a></li>
            <li><a href="<?= $site('consommationEau.php') ?>">Consommation d'eau</a></li>
            <li><a href="<?= $site('bilanEnvironnemental.php') ?>">Bilan environnemental</a></li>
          </ul>
        </li>
        <?php if ($connecte): ?>
          <!-- Même compte que le reste du site (connexion unique) -->
          <li class="dropdown"><a href="#">
              <span class="d-inline-flex align-items-center"><span class="ub-menu-avatar"><?= e(mb_strtoupper(mb_substr($prenom, 0, 1))) ?></span><?= e($prenom) ?></span>
              <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $site('profil.php') ?>">Mon profil</a></li>
              <li><a href="<?= $site('mesBadges.php') ?>">Mes badges</a></li>
              <?php if ($estAdmin): ?><li><a href="<?= e(site_url('BackOffice/listeUtilisateurs.php')) ?>">Back Office</a></li><?php endif; ?>
              <li><a href="<?= $site('deconnexion.php') ?>">Déconnexion</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li><a href="<?= $site('connexion.php') ?>">Connexion</a></li>
        <?php endif; ?>
        <li><a href="<?= $site('contact.html') ?>">Contact</a></li>
      </ul>
      <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
    </nav>

  </div>
</header>

<!-- Barre du module Tunisie2050 : recherche, langue, thème, notifications, points -->
<div class="t50-bar">
  <div class="container">
    <a class="t50-titre" href="<?= e(url(['page' => 'tounes'])) ?>"><i class="bi bi-globe-europe-africa"></i> Tunisie 2050</a>
    <div class="tb-tools">
      <button type="button" class="tb-tool" id="tbSearchBtn" data-i18n-title="search.open" title="Rechercher" aria-label="Rechercher">
        <i class="bi bi-search"></i>
      </button>

      <div class="dropdown">
        <button type="button" class="tb-tool tb-lang-btn" data-bs-toggle="dropdown" aria-expanded="false"
                data-i18n-title="lang.label" title="Langue" aria-label="Langue">
          <i class="bi bi-translate"></i><span id="tbLangCode">FR</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end tb-menu" id="tbLangMenu">
          <li><button type="button" class="dropdown-item" data-lang="ar">🇹🇳 العربية</button></li>
          <li><button type="button" class="dropdown-item" data-lang="fr">🇫🇷 Français</button></li>
          <li><button type="button" class="dropdown-item" data-lang="en">🇬🇧 English</button></li>
        </ul>
      </div>

      <button type="button" class="tb-tool" id="tbThemeBtn" data-i18n-title="theme.toggle" title="Mode sombre" aria-label="Mode sombre">
        <i class="bi bi-moon-stars" id="tbThemeIcon"></i>
      </button>

      <div class="dropdown">
        <button type="button" class="tb-tool tb-bell" id="tbBellBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                aria-expanded="false" data-i18n-title="notif.title" title="Notifications" aria-label="Notifications">
          <i class="bi bi-bell"></i><span class="tb-dot d-none" id="tbBellCount">0</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end tb-menu tb-notif" id="tbNotifMenu"></div>
      </div>

      <?php if ($estAdmin): ?>
        <a class="tb-tool" href="<?= e(admin_url(['page' => 'dashboard'])) ?>" title="Back Office Tunisie 2050" aria-label="Back Office"><i class="bi bi-speedometer2"></i></a>
      <?php endif; ?>

      <a class="tb-profile" href="<?= e(url(['page' => 'profil'])) ?>" title="Mon parcours 2050">
        <i class="bi bi-person-circle"></i>
        <span class="tb-points"><span id="tbPoints">0</span> <small data-i18n="common.pts">pts</small></span>
      </a>
    </div>
  </div>
</div>
