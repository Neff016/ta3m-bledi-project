<?php
// Gabarit du module Plantation et Suivi (appelé depuis index.php à la racine) : mêmes menu et pied de page que le site
$frontAssetBase = (defined('APP_BASE_URL') ? APP_BASE_URL : '../../') . 'View/FrontOffice/';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= htmlspecialchars($title ?? 'Taam Bledi', ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="<?= $frontAssetBase ?>assets/img/favicon.png" rel="icon">
  <link href="<?= $frontAssetBase ?>assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="<?= $frontAssetBase ?>assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="<?= $frontAssetBase ?>assets/css/main.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/css/plantation-module.css" rel="stylesheet">
  <link href="<?= $frontAssetBase ?>assets/css/plantations.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: Taam Bledi
  * Template URL: https://bootstrapmade.com/agriculture-bootstrap-website-template/
  * Updated: Aug 07 2024 with Bootstrap v5.3.3
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="index-page plantation-module">

  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="<?= $frontAssetBase ?>index.html" class="logo d-flex align-items-center">
        <!-- Uncomment the line below if you also wish to use an image logo -->
        <img src="<?= $frontAssetBase ?>assets/img/logo.png" alt="Taam Bledi">
        <!-- <h1 class="sitename">Taam Bledi</h1>  -->
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="<?= $frontAssetBase ?>index.html">Home</a></li>
          <li class="dropdown"><a href="<?= $frontAssetBase ?>about.html"><span>Découvrir</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li class="dropdown"><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=tounes"><span>Tunisie 2050</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
                <ul>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=tounes">Régions</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=carte">Carte interactive</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=cultures">Cultures menacées</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=decouvrir">Découvrir les cultures</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=comparer">Avant · Aujourd'hui · 2050</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=missions">Missions</a></li>
                  <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=profil">Mon parcours 2050</a></li>
                </ul>
              </li>
              <li><a href="<?= $frontAssetBase ?>services.html">Produits du terroir</a></li>
              <li><a href="<?= $frontAssetBase ?>blog.html">Blog</a></li>
              <li><a href="<?= $frontAssetBase ?>about.html">À propos</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=annonces"><span>Échanges</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=annonces">Annonces</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=carte">Carte des échanges</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=annonce-create">Publier une annonce</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=mes-annonces">Mes annonces</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=mes-propositions">Mes propositions</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=messages">Messages</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="<?= $frontAssetBase ?>../../ta3m_bledi_front/Front_Office/index.php?page=ateliers"><span>Communauté</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $frontAssetBase ?>../../ta3m_bledi_front/Front_Office/index.php?page=ateliers">Ateliers</a></li>
              <li><a href="<?= $frontAssetBase ?>../../ta3m_bledi_front/Front_Office/index.php?page=calendrier">Calendrier des ateliers</a></li>
              <li><a href="<?= $frontAssetBase ?>../../ta3m_bledi_front/Front_Office/index.php?page=mes-inscriptions">Mes inscriptions</a></li>
              <li><a href="<?= $frontAssetBase ?>terrainsCommunaute.php">Terrains de la communauté</a></li>
              <li><a href="<?= $frontAssetBase ?>testimonials.html">Témoignages</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="<?= $frontAssetBase ?>tableauDeBord.php" class="active"><span>Mon exploitation</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $frontAssetBase ?>tableauDeBord.php">Tableau de bord</a></li>
              <li><a href="<?= $frontAssetBase ?>mesTerrains.php">Mes terrains</a></li>
              <li><a href="<?= $frontAssetBase ?>mesRecoltes.php">Mes récoltes</a></li>
              <li><a href="<?= $frontAssetBase ?>../../index.php?action=plantations">Mes plantations</a></li>
              <li><a href="<?= $frontAssetBase ?>../../index.php?action=suivis">Mes suivis</a></li>
              <li><a href="<?= $frontAssetBase ?>recommandation.php">Recommandation IA</a></li>
              <li><a href="<?= $frontAssetBase ?>consommationEau.php">Consommation d'eau</a></li>
              <li><a href="<?= $frontAssetBase ?>bilanEnvironnemental.php">Bilan environnemental</a></li>
            </ul>
          </li>
          <li id="menuCompte"><a href="<?= $frontAssetBase ?>connexion.php">Connexion</a></li>
          <li><a href="<?= $frontAssetBase ?>contact.html">Contact</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>

    </div>
  </header>

  <main class="main">
    <section class="container my-5">
      <?= $content ?? '' ?>
    </section>

  </main>

  <footer id="footer" class="footer dark-background">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6 footer-about">
            <a href="<?= $frontAssetBase ?>index.html" class="logo d-flex align-items-center">
              <span class="sitename">Taam Bledi</span>
            </a>
            <p class="pt-3">La plateforme des agriculteurs tunisiens : terrains, récoltes, eau, climat, ateliers et préservation des variétés locales.</p>
            <div class="footer-contact pt-2">
              <p><i class="bi bi-geo-alt me-2"></i>ESPRIT, Ariana — Tunisie</p>
              <p><i class="bi bi-envelope me-2"></i><a href="<?= $frontAssetBase ?>contact.html">Nous écrire</a></p>
            </div>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Liens utiles</h4>
            <ul>
              <li><a href="<?= $frontAssetBase ?>index.html">Accueil</a></li>
              <li><a href="<?= $frontAssetBase ?>about.html">À propos</a></li>
              <li><a href="<?= $frontAssetBase ?>services.html">Produits</a></li>
              <li><a href="<?= $frontAssetBase ?>testimonials.html">Témoignages</a></li>
              <li><a href="<?= $frontAssetBase ?>blog.html">Blog</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Mon espace</h4>
            <ul>
              <li><a href="<?= $frontAssetBase ?>tableauDeBord.php">Tableau de bord</a></li>
              <li><a href="<?= $frontAssetBase ?>mesTerrains.php">Mes terrains</a></li>
              <li><a href="<?= $frontAssetBase ?>mesRecoltes.php">Mes récoltes</a></li>
              <li><a href="<?= $frontAssetBase ?>../../index.php?action=plantations">Mes plantations</a></li>
              <li><a href="<?= $frontAssetBase ?>profil.php">Mon profil</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Découvrir</h4>
            <ul>
              <li><a href="<?= $frontAssetBase ?>../../Tunisie2050/index.php?page=tounes">Tunisie 2050</a></li>
              <li><a href="<?= $frontAssetBase ?>../../ta3m_bledi_front/Front_Office/index.php?page=ateliers">Ateliers</a></li>
              <li><a href="<?= $frontAssetBase ?>../../EchangesRecoltes/index.php?page=annonces">Échanges de récoltes</a></li>
              <li><a href="<?= $frontAssetBase ?>recommandation.php">Recommandation IA</a></li>
              <li><a href="<?= $frontAssetBase ?>terrainsCommunaute.php">Terrains de la communauté</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Informations</h4>
            <ul>
              <li><a href="<?= $frontAssetBase ?>confidentialite.php">Politique de confidentialité</a></li>
              <li><a href="<?= $frontAssetBase ?>verifierCertificat.php">Vérifier un certificat</a></li>
              <li><a href="<?= $frontAssetBase ?>contact.html">Contact</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
    <div class="copyright text-center">
      <div class="container">
        <div>© 2026 <strong>Taam Bledi</strong> — Projet Web 2A, ESPRIT. Tous droits réservés.</div>
        <div class="credits small opacity-75">Modèle graphique : <a href="https://bootstrapmade.com/">BootstrapMade</a> · Cartes : © OpenStreetMap</div>
      </div>
    </div>
  </footer>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="<?= $frontAssetBase ?>assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="<?= $frontAssetBase ?>assets/vendor/php-email-form/validate.js"></script>
  <script src="<?= $frontAssetBase ?>assets/vendor/aos/aos.js"></script>
  <script src="<?= $frontAssetBase ?>assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="<?= $frontAssetBase ?>assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="<?= $frontAssetBase ?>assets/js/menu-compte.js"></script>
  <script src="<?= $frontAssetBase ?>assets/js/main.js"></script>
  <script src="<?= $frontAssetBase ?>assets/js/plantation-app.js"></script>
  <script src="<?= $frontAssetBase ?>assets/js/plantation-validation.js"></script>

</body>

</html>