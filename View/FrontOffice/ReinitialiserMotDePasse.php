<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

// Accessible seulement après avoir validé le code
if (empty($_SESSION['reset_autorise'])) {
    header('Location: MotDePasseOublie.php');
    exit;
}

$utilisateurC = new UtilisateurController();
$idUtilisateur = (int) $_SESSION['reset_autorise'];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreurs = $utilisateurC->validateMotDePasse(
        $_POST['nouveauMdp'] ?? '', $_POST['confirmMdp'] ?? '', 'nouveauMdp', 'confirmMdp'
    );
    if (empty($erreurs)) {
        $utilisateurC->updateMotDePasse($idUtilisateur, $_POST['nouveauMdp']);  // efface aussi le code
        unset($_SESSION['reset_autorise'], $_SESSION['reset_email'], $_SESSION['reset_dernier_envoi']);
        setFlash('Mot de passe changé. Vous pouvez vous connecter.');
        header('Location: connexion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Taam Bledi - Nouveau mot de passe</title>
  <meta name="description" content="">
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
  <link href="assets/css/utilisateurs.css" rel="stylesheet">

  <!-- =======================================================
  * Template Name: AgriCulture
  * Template URL: https://bootstrapmade.com/agriculture-bootstrap-website-template/
  * Updated: Aug 07 2024 with Bootstrap v5.3.3
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body class="about-page">

  <?php require __DIR__ . '/partials/entete.php'; ?>

  <main class="main">
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Espace utilisateur</span>
          <h1>Nouveau mot de passe</h1>
        </div>

        <div class="ub-card">
          <div class="alert alert-success">Code vérifié ✔ Choisissez votre nouveau mot de passe.</div>
          <form id="formReinitialiser" action="" method="POST" novalidate>
            <?= champCsrf() ?>
            <div class="mb-3">
              <label for="nouveauMdp" class="form-label">Nouveau mot de passe</label>
              <input type="password" class="form-control <?= isset($erreurs['nouveauMdp']) ? 'is-invalid' : '' ?>"
                     id="nouveauMdp" name="nouveauMdp">
              <small class="text-muted">8 caractères minimum, avec au moins une lettre et un chiffre.</small>
              <div class="ub-erreur" id="erreur-nouveauMdp"><?= e($erreurs['nouveauMdp'] ?? '') ?></div>
            </div>
            <div class="mb-3">
              <label for="confirmMdp" class="form-label">Confirmer le mot de passe</label>
              <input type="password" class="form-control <?= isset($erreurs['confirmMdp']) ? 'is-invalid' : '' ?>"
                     id="confirmMdp" name="confirmMdp">
              <div class="ub-erreur" id="erreur-confirmMdp"><?= e($erreurs['confirmMdp'] ?? '') ?></div>
            </div>
            <button type="submit" class="ub-btn">Changer le mot de passe</button>
          </form>
        </div>

      </div>
    </section>
    <script src="assets/js/validation-utilisateurs.js"></script>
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