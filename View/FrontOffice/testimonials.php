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
  <title>Témoignages - Taam Bledi</title>
  <!-- Partage sur les réseaux sociaux + application installable -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Taam Bledi">
  <meta property="og:title" content="Témoignages - Taam Bledi">
  <meta property="og:description" content="Témoignages des agriculteurs tunisiens sur les variétés traditionnelles.">
  <meta property="og:image" content="assets/img/hero_3.jpg">
  <meta name="theme-color" content="#2f5d3a">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="assets/img/icone-192.png">
  <meta name="description" content="Témoignages des agriculteurs tunisiens sur les variétés traditionnelles.">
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
  <link href="assets/css/main.css" rel="stylesheet">
  <link href="assets/css/musee.css" rel="stylesheet">
  <link href="assets/css/taam.css" rel="stylesheet">
</head>

<body class="index-page">
  <?php require __DIR__ . '/partials/entete.php'; ?>

  <main class="container pb-4">
    <section class="page-banner">
      <div>
        <div class="eyebrow">Mémoire vivante</div>
        <h1>Témoignages</h1>
        <p>Écoutez celles et ceux qui ont cultivé ces variétés, et partagez votre histoire.</p>
      </div>
      <a href="#add-testimonial" class="btn-dark-green"></a>
    </section>

    
    <section id="add-testimonial" class="panel">
      <div class="panel-head"><h2>Ajouter un témoignage</h2><span class="muted">Réservé aux utilisateurs connectés</span></div>

      <!-- Visiteur non connecté -->
      <div id="testiLoginPrompt" class="login-prompt" hidden>
        <i class="bi bi-lock"></i>
        <h4 class="mt-2">Connexion requise</h4>
        <p>Seuls les utilisateurs connectés peuvent ajouter un témoignage.</p>
        <a href="connexion.php?redirect=testimonials.php" class="btn-dark-green">Se connecter</a>
      </div>

      <!-- Utilisateur connecté -->
      <div id="testiFormWrap" hidden>
        <form id="testiForm" novalidate>
          <div class="row g-3">
            <div class="col-md-6"><label for="tAuthor" class="form-label">Votre nom</label><input type="text" id="tAuthor" class="form-control" readonly></div>
            <div class="col-md-6"><label for="tVariety" class="form-label">Variété concernée</label><select id="tVariety" class="form-select"></select></div>
            <div class="col-md-6"><label for="tRegion" class="form-label">Votre région</label><input type="text" id="tRegion" class="form-control" placeholder="Ex : Kairouan" required></div>
            <div class="col-md-6"><label for="tRating" class="form-label">Votre note</label>
              <select id="tRating" class="form-select" required>
                <option value="">Choisir…</option>
                <option value="5">5 — Excellent</option>
                <option value="4">4 — Très bien</option>
                <option value="3">3 — Bien</option>
                <option value="2">2 — Moyen</option>
                <option value="1">1 — Décevant</option>
              </select></div>
            <div class="col-12"><label for="tText" class="form-label">Votre témoignage</label>
              <textarea id="tText" class="form-control" rows="5" minlength="20" maxlength="600" placeholder="Racontez votre souvenir…" required></textarea>
              <button type="button" id="ttsBtn" class="btn btn-outline-success btn-sm mt-2" aria-label="Écouter mon témoignage" title="Écouter mon témoignage"><i class="bi bi-volume-up-fill"></i> Écouter</button></div>
            <div class="col-12"><label for="tAudio" class="form-label">Joindre un audio <span class="muted fw-normal">(facultatif, 1,5 Mo max)</span></label>
              <input type="file" id="tAudio" class="form-control" accept="audio/*"></div>
          </div>
          <button type="submit" class="btn-dark-green mt-4"><i class="bi bi-send"></i> Envoyer</button>
          <div id="testiMsg" class="alert mt-3" role="alert" hidden></div>
          <p class="small muted mt-3 mb-0">Votre témoignage sera examiné par la modération IA puis validé par un administrateur avant publication.</p>
        </form>
      </div>
    </section>

    <!-- Liste des témoignages -->
    <section class="panel mt-4">
      <div class="panel-head"><h2>Témoignages</h2><span class="muted" id="testiCount"></span></div>
      <div id="testiList" class="row g-3">
        <div class="col-12"><p class="muted text-center py-4">Chargement…</p></div>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/partials/pied.php'; ?>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>
  <script src="assets/js/musee.js"></script>

</body>
</html>