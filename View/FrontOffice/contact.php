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
  <title>Contact - Taam Bledi</title>
  <!-- Partage sur les réseaux sociaux + application installable -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Taam Bledi">
  <meta property="og:title" content="Contact - Taam Bledi">
  <meta property="og:description" content="Contactez l'équipe Taam Bledi : question, problème de compte ou idée d'amélioration.">
  <meta property="og:image" content="assets/img/hero_4.jpg">
  <meta name="theme-color" content="#2f5d3a">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="assets/img/icone-192.png">
  <meta name="description" content="Contactez l'équipe Taam Bledi : question, problème de compte ou idée d'amélioration.">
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

<body class="contact-page">

  <?php require __DIR__ . '/partials/entete.php'; ?>

  <main class="main">

    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(assets/img/page-title-bg.webp);">
      <div class="container position-relative">
        <h1>Contact</h1>
        <p>
          Home
          /
          Contact
        </p>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="index.php">Accueil</a></li>
            <li class="current">Contact</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

    <!-- Contact Section -->
    <section id="contact" class="contact section">

      <div class="mb-5">
        <iframe style="width: 100%; height: 400px; border:0;" title="ESPRIT, Ariana — Tunisie" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=10.170%2C36.888%2C10.210%2C36.910&amp;layer=mapnik&amp;marker=36.8992%2C10.1897"></iframe>
      </div><!-- End Google Maps -->

      <div class="container" data-aos="fade">

        <div class="row gy-5 gx-lg-5">

          <div class="col-lg-4">

            <div class="info">
              <h3>Contactez-nous</h3>
              <p>Une question sur la plateforme, un problème de compte ou une idée d'amélioration ? Écrivez-nous, l'équipe vous répond.</p>

              <div class="info-item d-flex">
                <i class="bi bi-geo-alt flex-shrink-0"></i>
                <div>
                  <h4>Adresse :</h4>
                  <p>ESPRIT, Ariana — Tunisie</p>
                </div>
              </div><!-- End Info Item -->

              <div class="info-item d-flex">
                <i class="bi bi-envelope flex-shrink-0"></i>
                <div>
                  <h4>Email :</h4>
                  <p>Utilisez le formulaire ci-contre</p>
                </div>
              </div><!-- End Info Item -->

              

            </div>

          </div>

          <div class="col-lg-8">
            <form action="envoyerContact.php" method="post" role="form" class="php-email-form">
              <input type="text" name="site_web" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-5000px" aria-hidden="true">
              <div class="row">
                <div class="col-md-6 form-group">
                  <input type="text" name="name" class="form-control" id="name" placeholder="Votre nom" maxlength="100" required="">
                </div>
                <div class="col-md-6 form-group mt-3 mt-md-0">
                  <input type="email" class="form-control" name="email" id="email" placeholder="Votre email" maxlength="150" required="">
                </div>
              </div>
              <div class="form-group mt-3">
                <input type="text" class="form-control" name="subject" id="subject" placeholder="Sujet" maxlength="150" required="">
              </div>
              <div class="form-group mt-3">
                <textarea class="form-control" name="message" rows="6" placeholder="Votre message" required="" maxlength="3000"></textarea>
              </div>
              <div class="my-3">
                <div class="loading">Envoi en cours…</div>
                <div class="error-message"></div>
                <div class="sent-message">Votre message a bien été envoyé. Merci !</div>
              </div>
              <div class="text-center"><button type="submit">Envoyer le message</button></div>
            </form>
          </div><!-- End Contact Form -->

        </div>

      </div>

    </section><!-- /Contact Section -->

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
