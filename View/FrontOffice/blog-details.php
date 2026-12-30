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
  <title>Article - Taam Bledi</title>
  <!-- Partage sur les réseaux sociaux + application installable -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Taam Bledi">
  <meta property="og:title" content="Article - Taam Bledi">
  <meta property="og:description" content="Article du blog Taam Bledi : conseils pratiques pour les agriculteurs tunisiens.">
  <meta property="og:image" content="assets/img/blog/blog-1.jpg">
  <meta name="theme-color" content="#2f5d3a">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="assets/img/icone-192.png">
  <meta name="description" content="Article du blog Taam Bledi : conseils pratiques pour les agriculteurs tunisiens.">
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

<body class="blog-details-page">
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
            <li class="current">Article</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

    <div class="container">
      <div class="row">

        <div class="col-lg-8">
          <section id="blog-details" class="blog-details section">
            <div class="container">
              <article class="article" data-article="eau">
                <div class="post-img">
                  <img src="assets/img/blog/blog-1.jpg" alt="Irriguer moins et mieux : la méthode FAO-56 expliquée" class="img-fluid">
                </div>
                <h2 class="title">Irriguer moins et mieux : la méthode FAO-56 expliquée</h2>
                <div class="meta-top">
                  <ul>
                    <li class="d-flex align-items-center"><i class="bi bi-person"></i> <span>Équipe Taam Bledi</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-clock"></i> <span>10 décembre 2026</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-folder2"></i> <span>Irrigation</span></li>
                  </ul>
                </div>
                <div class="content">
                  <p>Une plante ne consomme pas la même quantité d'eau toute l'année. La méthode FAO-56, utilisée par les agronomes du monde entier, permet d'estimer ce besoin à partir de deux valeurs simples.</p>
                  <p>La première est l'évapotranspiration de référence (ET0) : la quantité d'eau qu'un gazon bien arrosé perd chaque jour, calculée à partir de la température, du vent, du soleil et de l'humidité. Taam Bledi la récupère automatiquement grâce aux prévisions météo de la ville de votre terrain.</p>
                  <p>La seconde est le coefficient cultural (kc), propre à chaque culture et à chaque stade : faible au semis, plus élevé en pleine croissance, puis en baisse avant la récolte. Le besoin de la culture vaut ET0 × kc.</p>
                  <p>Dans la page « Consommation d'eau », il suffit de choisir le terrain et la culture : vous obtenez le besoin en litres et la part qu'il faut réellement apporter par irrigation une fois la pluie déduite.</p>
                  <blockquote><p><strong>À retenir</strong> — Arroser selon le besoin réel évite le gaspillage, limite la salinisation des sols et réduit la facture de pompage.</p></blockquote>
                </div>
              </article>
              <article class="article" data-article="climat" hidden>
                <div class="post-img">
                  <img src="assets/img/blog/blog-2.jpg" alt="Les variétés tunisiennes face au climat de 2050" class="img-fluid">
                </div>
                <h2 class="title">Les variétés tunisiennes face au climat de 2050</h2>
                <div class="meta-top">
                  <ul>
                    <li class="d-flex align-items-center"><i class="bi bi-person"></i> <span>Équipe Taam Bledi</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-clock"></i> <span>2 décembre 2026</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-folder2"></i> <span>Climat</span></li>
                  </ul>
                </div>
                <div class="content">
                  <p>Les projections climatiques prévoient pour la Tunisie des étés plus chauds et des pluies plus irrégulières. Toutes les régions ne seront pas touchées de la même façon, et certaines cultures traditionnelles deviennent plus fragiles.</p>
                  <p>Le module Tunisie 2050 de Taam Bledi présente, région par région, l'évolution attendue des températures et des précipitations, ainsi que les cultures menacées et celles qui s'adaptent mieux.</p>
                  <p>Les variétés locales, sélectionnées depuis des générations, sont souvent plus résistantes à la sécheresse que les variétés importées. Les conserver, c'est garder des solutions pour demain : c'est le rôle du Musée des variétés et de l'adoption de graines.</p>
                  <blockquote><p><strong>Pour aller plus loin</strong> — Explorez la carte interactive de Tunisie 2050 et comparez « avant, aujourd'hui et 2050 » pour votre région.</p></blockquote>
                </div>
              </article>
              <article class="article" data-article="qr" hidden>
                <div class="post-img">
                  <img src="assets/img/blog/blog-3.jpg" alt="Tracer ses récoltes avec un QR code" class="img-fluid">
                </div>
                <h2 class="title">Tracer ses récoltes avec un QR code</h2>
                <div class="meta-top">
                  <ul>
                    <li class="d-flex align-items-center"><i class="bi bi-person"></i> <span>Équipe Taam Bledi</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-clock"></i> <span>25 novembre 2026</span></li>
                    <li class="d-flex align-items-center"><i class="bi bi-folder2"></i> <span>Traçabilité</span></li>
                  </ul>
                </div>
                <div class="content">
                  <p>Les acheteurs veulent savoir d'où vient ce qu'ils mangent. Avec Taam Bledi, chaque récolte peut recevoir une étiquette QR à imprimer et à coller sur les caisses.</p>
                  <p>En scannant le code avec son téléphone, l'acheteur ouvre une page publique : culture, ville, date de récolte, qualité et, si le terrain est certifié, la mention agriculture biologique. Les informations personnelles de l'agriculteur ne sont jamais affichées.</p>
                  <p>La traçabilité valorise le travail des producteurs et rassure les clients. Elle permet aussi d'obtenir le badge « Producteur traçable ».</p>
                  <blockquote><p><strong>Comment faire</strong> — Ouvrez « Mes récoltes », cliquez sur l'icône QR de la récolte, puis imprimez l'étiquette.</p></blockquote>
                </div>
              </article>
              <p class="mt-4"><a href="blog.php" class="btn-cta">← Tous les articles</a></p>
            </div>
          </section>
          <script>
            // Affiche l'article demandé : blog-details.php?article=eau | climat | qr
            (function () {
              var cle = new URLSearchParams(location.search).get('article') || 'eau';
              var cible = document.querySelector('[data-article="' + cle + '"]') ? cle : 'eau';
              document.querySelectorAll('[data-article]').forEach(function (a) { a.hidden = a.getAttribute('data-article') !== cible; });
              var t = document.querySelector('[data-article="' + cible + '"] .title');
              if (t) document.title = t.textContent + ' - Taam Bledi';
            })();
          </script>
        </div>

        <div class="col-lg-4 sidebar">

          <div class="widgets-container">
            <div class="widget-item tb-partage">
              <h3 class="widget-title">Partager cet article</h3>
              <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-success" data-partage="whatsapp" target="_blank" rel="noopener" href="#"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                <a class="btn btn-sm btn-primary" data-partage="facebook" target="_blank" rel="noopener" href="#"><i class="bi bi-facebook"></i> Facebook</a>
                <a class="btn btn-sm btn-secondary" data-partage="linkedin" target="_blank" rel="noopener" href="#"><i class="bi bi-linkedin"></i> LinkedIn</a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-partage="copier"><i class="bi bi-link-45deg"></i> Copier le lien</button>
              </div>
            </div>
            <script>
              (function () {
                var url = location.href, titre = document.title;
                var liens = {
                  whatsapp: 'https://wa.me/?text=' + encodeURIComponent(titre + ' ' + url),
                  facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url),
                  linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(url)
                };
                document.querySelectorAll('[data-partage]').forEach(function (b) {
                  var type = b.getAttribute('data-partage');
                  if (liens[type]) { b.href = liens[type]; return; }
                  b.addEventListener('click', function () {
                    var fini = function () { b.innerHTML = '<i class="bi bi-check2"></i> Lien copié'; };
                    if (navigator.clipboard) navigator.clipboard.writeText(url).then(fini); else fini();
                  });
                });
              })();
            </script>
            <div class="blog-author-widget widget-item">
              <h4>Équipe Taam Bledi</h4>
              <p>Les articles sont écrits par l'équipe du projet pour aider les agriculteurs à utiliser la plateforme et à mieux gérer leurs cultures.</p>
            </div>
            <div class="recent-posts-widget-2 widget-item">
              <h3 class="widget-title">Articles</h3>
              <div class="post-item">
                <h4><a href="blog-details.php?article=eau">Irriguer moins et mieux : la méthode FAO-56 expliquée</a></h4>
                <time>10 décembre 2026</time>
              </div>
              <div class="post-item">
                <h4><a href="blog-details.php?article=climat">Les variétés tunisiennes face au climat de 2050</a></h4>
                <time>2 décembre 2026</time>
              </div>
              <div class="post-item">
                <h4><a href="blog-details.php?article=qr">Tracer ses récoltes avec un QR code</a></h4>
                <time>25 novembre 2026</time>
              </div>
            </div>
            <div class="tags-widget widget-item">
              <h3 class="widget-title">Thèmes</h3>
              <ul>
                <li><a href="consommationEau.php">Irrigation</a></li>
                <li><a href="../../Tunisie2050/index.php?page=tounes">Climat</a></li>
                <li><a href="mesRecoltes.php">Traçabilité</a></li>
                <li><a href="services.php">Variétés</a></li>
                <li><a href="recommandation.php">Recommandation</a></li>
              </ul>
            </div>

          </div>

        </div>

      </div>
    </div>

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
