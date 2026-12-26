<?php
/*
 * En-tête du site Taam Bledi (même logo, même menu, même compte que les autres pages).
 * « Échanges » est le menu actif. Liens absolus : le module est dans le dossier EchangesRecoltes.
 */
$racine   = Config::siteBase();                                     // /ta3m-bledi-project
$site     = fn(string $page) => e($racine . '/View/FrontOffice/' . $page);
$t50      = $racine . '/Tunisie2050/index.php?page=';
$ateliers = $racine . '/ta3m_bledi_front/Front_Office/index.php?page=';
$compte   = current_user();
$prenom   = (string) ($_SESSION['prenom'] ?? ($compte['prenom'] ?? ''));
?>
<header id="header" class="header d-flex align-items-center position-relative">
  <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

    <a href="<?= $site('index.html') ?>" class="logo d-flex align-items-center">
      <img src="<?= $site('assets/img/logo.png') ?>" alt="Taam Bledi">
    </a>

    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="<?= $site('index.html') ?>">Accueil</a></li>
        <li class="dropdown"><a href="<?= $site('about.html') ?>"><span>Découvrir</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li class="dropdown"><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=tounes"><span>Tunisie 2050</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
              <ul>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=tounes">Régions</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=carte">Carte interactive</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=cultures">Cultures menacées</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=decouvrir">Découvrir les cultures</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=comparer">Avant · Aujourd'hui · 2050</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=missions">Missions</a></li>
                <li><a href="<?= e($racine) ?>/Tunisie2050/index.php?page=profil">Mon parcours 2050</a></li>
              </ul>
            </li>
            <li><a href="<?= $site('services.html') ?>">Produits du terroir</a></li>
            <li><a href="<?= $site('blog.html') ?>">Blog</a></li>
            <li><a href="<?= $site('about.html') ?>">À propos</a></li>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=annonces" class="active"><span>Échanges</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=annonces">Annonces</a></li>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=carte">Carte des échanges</a></li>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=annonce-create">Publier une annonce</a></li>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=mes-annonces">Mes annonces</a></li>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=mes-propositions">Mes propositions</a></li>
            <li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=messages">Messages<?php if (!empty($msgNonLus)): ?> <span class="badge rounded-pill bg-danger ms-1"><?= $msgNonLus > 99 ? '99+' : (int) $msgNonLus ?></span><?php endif; ?></a></li>
            <?php if ($compte): ?><li><a href="<?= e($racine) ?>/EchangesRecoltes/index.php?page=notifications">Notifications<?php if (!empty($nonLues)): ?> <span class="badge rounded-pill bg-danger ms-1"><?= $nonLues > 99 ? '99+' : (int) $nonLues ?></span><?php endif; ?></a></li><?php endif; ?>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= e($racine) ?>/ta3m_bledi_front/Front_Office/index.php?page=ateliers"><span>Communauté</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= e($racine) ?>/ta3m_bledi_front/Front_Office/index.php?page=ateliers">Ateliers</a></li>
            <li><a href="<?= e($racine) ?>/ta3m_bledi_front/Front_Office/index.php?page=calendrier">Calendrier des ateliers</a></li>
            <li><a href="<?= e($racine) ?>/ta3m_bledi_front/Front_Office/index.php?page=mes-inscriptions">Mes inscriptions</a></li>
            <li><a href="<?= $site('terrainsCommunaute.php') ?>">Terrains de la communauté</a></li>
            <li><a href="<?= $site('testimonials.html') ?>">Témoignages</a></li>
          </ul>
        </li>
        <li class="dropdown"><a href="<?= $site('tableauDeBord.php') ?>"><span>Mon exploitation</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
          <ul>
            <li><a href="<?= $site('tableauDeBord.php') ?>">Tableau de bord</a></li>
            <li><a href="<?= $site('mesTerrains.php') ?>">Mes terrains</a></li>
            <li><a href="<?= $site('mesRecoltes.php') ?>">Mes récoltes</a></li>
            <li><a href="<?= e($racine) ?>/index.php?action=plantations">Mes plantations</a></li>
            <li><a href="<?= e($racine) ?>/index.php?action=suivis">Mes suivis</a></li>
            <li><a href="<?= $site('recommandation.php') ?>">Recommandation IA</a></li>
            <li><a href="<?= $site('consommationEau.php') ?>">Consommation d'eau</a></li>
            <li><a href="<?= $site('bilanEnvironnemental.php') ?>">Bilan environnemental</a></li>
          </ul>
        </li>
        <?php if ($compte): ?>
          <li class="dropdown"><a href="#">
              <span class="d-inline-flex align-items-center"><span class="ub-menu-avatar"><?= e(mb_strtoupper(mb_substr($prenom, 0, 1))) ?></span><?= e($prenom) ?></span>
              <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $site('profil.php') ?>">Mon profil</a></li>
              <li><a href="<?= $site('mesBadges.php') ?>">Mes badges</a></li>
              <?php if ($compte['role'] === 'admin'): ?><li><a href="<?= e($racine) ?>/View/BackOffice/listeUtilisateurs.php">Back Office</a></li><?php endif; ?>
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
