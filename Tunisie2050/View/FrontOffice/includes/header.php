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
        <li><a href="<?= $site('index.html') ?>">Accueil</a></li>
        <li class="dropdown"><a href="<?= $site('about.html') ?>" class="active"><span>Découvrir</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li class="dropdown"><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=tounes') ?>"><span>Tunisie 2050</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
              <ul>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=tounes') ?>" class="<?= $currentPage === 'tounes' ? 'active' : '' ?>">Régions</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=carte') ?>" class="<?= $currentPage === 'carte' ? 'active' : '' ?>">Carte interactive</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=cultures') ?>" class="<?= $currentPage === 'cultures' ? 'active' : '' ?>">Cultures menacées</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=decouvrir') ?>" class="<?= $currentPage === 'decouvrir' ? 'active' : '' ?>">Découvrir les cultures</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=comparer') ?>" class="<?= $currentPage === 'comparer' ? 'active' : '' ?>">Avant · Aujourd'hui · 2050</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=missions') ?>" class="<?= $currentPage === 'missions' ? 'active' : '' ?>">Missions</a></li>
                <li><a href="<?= e(dirname(site_url('x'), 2) . '/Tunisie2050/index.php?page=profil') ?>" class="<?= $currentPage === 'profil' ? 'active' : '' ?>">Mon parcours 2050</a></li>
              </ul>
            </li>
            <li><a href="<?= $site('services.html') ?>">Produits du terroir</a></li>
            <li><a href="<?= $site('blog.html') ?>">Blog</a></li>
            <li><a href="<?= $site('about.html') ?>">À propos</a></li>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=annonces') ?>"><span>Échanges</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=annonces') ?>">Annonces</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=carte') ?>">Carte des échanges</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=annonce-create') ?>">Publier une annonce</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=mes-annonces') ?>">Mes annonces</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=mes-propositions') ?>">Mes propositions</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/EchangesRecoltes/index.php?page=messages') ?>">Messages</a></li>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= e(dirname(site_url('x'), 2) . '/ta3m_bledi_front/Front_Office/index.php?page=ateliers') ?>"><span>Communauté</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/ta3m_bledi_front/Front_Office/index.php?page=ateliers') ?>">Ateliers</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/ta3m_bledi_front/Front_Office/index.php?page=calendrier') ?>">Calendrier des ateliers</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/ta3m_bledi_front/Front_Office/index.php?page=mes-inscriptions') ?>">Mes inscriptions</a></li>
            <li><a href="<?= $site('terrainsCommunaute.php') ?>">Terrains de la communauté</a></li>
            <li><a href="<?= $site('testimonials.html') ?>">Témoignages</a></li>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= $site('tableauDeBord.php') ?>"><span>Mon exploitation</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= $site('tableauDeBord.php') ?>">Tableau de bord</a></li>
            <li><a href="<?= $site('mesTerrains.php') ?>">Mes terrains</a></li>
            <li><a href="<?= $site('mesRecoltes.php') ?>">Mes récoltes</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/index.php?action=plantations') ?>">Mes plantations</a></li>
            <li><a href="<?= e(dirname(site_url('x'), 2) . '/index.php?action=suivis') ?>">Mes suivis</a></li>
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

<!-- Barre du module Tunisie2050 : titre + recherche
     (langue, mode sombre et notifications sont dans l'en-tête, comme sur tout le site : assets/js/outils-site.js) -->
<div class="t50-bar">
  <div class="container">
    <a class="t50-titre" href="<?= e(url(['page' => 'tounes'])) ?>"><i class="bi bi-globe-europe-africa"></i> Tunisie 2050</a>
    <div class="tb-tools">
      <button type="button" class="tb-tool" id="tbSearchBtn" data-i18n-title="search.open" title="Rechercher" aria-label="Rechercher">
        <i class="bi bi-search"></i>
      </button>
    </div>
  </div>
</div>
