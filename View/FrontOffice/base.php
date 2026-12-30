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

  <?php require __DIR__ . '/partials/entete.php'; ?>

  <main class="main">
    <section class="container my-5">
      <?= $content ?? '' ?>
    </section>

  </main>

  <?php require __DIR__ . '/partials/pied.php'; ?>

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
  <script src="<?= $frontAssetBase ?>assets/js/main.js"></script>
  <script src="<?= $frontAssetBase ?>assets/js/plantation-app.js"></script>
  <script src="<?= $frontAssetBase ?>assets/js/plantation-validation.js"></script>

</body>

</html>