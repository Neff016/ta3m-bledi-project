<?php
// Page publique : session du site (pour le menu du compte), même en-tête et même pied de page que tout le site
require_once __DIR__ . '/../../Controller/AuthGuard.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Blog - Taam Bledi</title>
  <!-- Partage sur les réseaux sociaux + application installable -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Taam Bledi">
  <meta property="og:title" content="Blog - Taam Bledi">
  <meta property="og:description" content="Conseils agricoles : irrigation FAO-56, climat 2050, traçabilité par QR code.">
  <meta property="og:image" content="assets/img/blog/blog-1.jpg">
  <meta name="theme-color" content="#2f5d3a">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="assets/img/icone-192.png">
  <meta name="description" content="Conseils agricoles : irrigation FAO-56, climat 2050, traçabilité par QR code.">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: AgriCulture
  * Template URL: https://bootstrapmade.com/agriculture-bootstrap-website-template/
  * Updated: Aug 07 2024 with Bootstrap v5.3.3
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="blog-page">

  <?php require __DIR__ . '/partials/entete.php'; ?>

  <main class="main">

    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(assets/img/page-title-bg.webp);">
      <div class="container position-relative">
        <h1>Blog</h1>
        <p>Conseils et actualités pour les agriculteurs tunisiens.</p>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="index.php">Accueil</a></li>
            <li class="current">Blog</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

    <!-- Blog Posts 2 Section -->
    <section id="blog-posts-2" class="blog-posts-2 section">

      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4">
            <article class="position-relative h-100">
              <div class="post-img position-relative overflow-hidden">
                <img src="assets/img/blog/blog-1.jpg" class="img-fluid" alt="Irriguer moins et mieux : la méthode FAO-56 expliquée">
              </div>
              <div class="meta d-flex align-items-end">
                <span class="post-date"><span>10</span>Décembre</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-person"></i> <span class="ps-2">Équipe Taam Bledi</span>
                </div>
                <span class="px-3 text-black-50">/</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-folder2"></i> <span class="ps-2">Irrigation</span>
                </div>
              </div>
              <div class="post-content d-flex flex-column">
                <h3 class="post-title">Irriguer moins et mieux : la méthode FAO-56 expliquée</h3>
                <a href="blog-details.php?article=eau" class="readmore stretched-link"><span>Lire la suite</span><i class="bi bi-arrow-right"></i></a>
              </div>
            </article>
          </div>
          <div class="col-lg-4">
            <article class="position-relative h-100">
              <div class="post-img position-relative overflow-hidden">
                <img src="assets/img/blog/blog-2.jpg" class="img-fluid" alt="Les variétés tunisiennes face au climat de 2050">
              </div>
              <div class="meta d-flex align-items-end">
                <span class="post-date"><span>02</span>Décembre</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-person"></i> <span class="ps-2">Équipe Taam Bledi</span>
                </div>
                <span class="px-3 text-black-50">/</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-folder2"></i> <span class="ps-2">Climat</span>
                </div>
              </div>
              <div class="post-content d-flex flex-column">
                <h3 class="post-title">Les variétés tunisiennes face au climat de 2050</h3>
                <a href="blog-details.php?article=climat" class="readmore stretched-link"><span>Lire la suite</span><i class="bi bi-arrow-right"></i></a>
              </div>
            </article>
          </div>
          <div class="col-lg-4">
            <article class="position-relative h-100">
              <div class="post-img position-relative overflow-hidden">
                <img src="assets/img/blog/blog-3.jpg" class="img-fluid" alt="Tracer ses récoltes avec un QR code">
              </div>
              <div class="meta d-flex align-items-end">
                <span class="post-date"><span>25</span>Novembre</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-person"></i> <span class="ps-2">Équipe Taam Bledi</span>
                </div>
                <span class="px-3 text-black-50">/</span>
                <div class="d-flex align-items-center">
                  <i class="bi bi-folder2"></i> <span class="ps-2">Traçabilité</span>
                </div>
              </div>
              <div class="post-content d-flex flex-column">
                <h3 class="post-title">Tracer ses récoltes avec un QR code</h3>
                <a href="blog-details.php?article=qr" class="readmore stretched-link"><span>Lire la suite</span><i class="bi bi-arrow-right"></i></a>
              </div>
            </article>
          </div>
        </div>
      </div>

    </section><!-- /Blog Posts 2 Section -->

    <!-- Blog Pagination Section -->
    <section id="blog-pagination" class="blog-pagination section">

      <div class="container">
        <div class="d-flex justify-content-center">
          <ul>
            <li><a href="#"><i class="bi bi-chevron-left"></i></a></li>
            <li><a href="#">1</a></li>
            <li><a href="#" class="active">2</a></li>
            <li><a href="#">3</a></li>
            <li><a href="#">4</a></li>
            <li>...</li>
            <li><a href="#">10</a></li>
            <li><a href="#"><i class="bi bi-chevron-right"></i></a></li>
          </ul>
        </div>
      </div>

    </section><!-- /Blog Pagination Section -->

    <!-- Call To Action Section -->
    <section id="call-to-action" class="call-to-action section light-background">
      <div class="content">
        <div class="container">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <h3>Rejoignez la communauté Taam Bledi</h3>
              <p class="opacity-50">Créez votre compte gratuit : vos terrains, vos récoltes, vos badges et les ateliers près de chez vous.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
              <a href="inscription.php" class="btn btn-secondary px-4 py-2">Créer mon compte</a>
            </div>
          </div>
        </div>
      </div>
    </section><!-- /Call To Action Section -->

  </main>

  <?php require __DIR__ . '/partials/pied.php'; ?>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

</body>

</html>
