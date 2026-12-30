<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

$utilisateurC = new UtilisateurController();
$erreurs      = [];
$email        = '';

// Déjà connecté ? On montre quand même la page : se connecter avec un autre compte
// fermera automatiquement la session actuelle.
$dejaConnecte = !empty($_SESSION['user_id'])
    ? trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))
    : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['motDePasse'] ?? '';

    // Contrôle de saisie
    if ($email === '') {
        $erreurs['email'] = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "L'email n'est pas valide (exemple@mail.com).";
    }
    if ($motDePasse === '') {
        $erreurs['motDePasse'] = 'Le mot de passe est obligatoire.';
    }

    if (empty($erreurs)) {
        $resultat = $utilisateurC->connecter($email, $motDePasse);
        if ($resultat['ok']) {
            header('Location: ' . demarrerSession($utilisateurC, $resultat['user']));
            exit;
        }
        $erreurs['general'] = $resultat['erreur'];
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Taam Bledi - Connexion</title>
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
          <h1>Connexion</h1>
        </div>

        <div class="ub-card">
          <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>
          <?php if ($dejaConnecte): ?>
            <div class="alert alert-info">
              Vous êtes connecté(e) en tant que <strong><?= e($dejaConnecte) ?></strong>.
              Se connecter avec un autre compte fermera automatiquement cette session.
            </div>
          <?php endif; ?>
          <?php if (isset($erreurs['general'])): ?>
            <div class="alert alert-danger"><?= e($erreurs['general']) ?></div>
          <?php endif; ?>

          <form id="formConnexion" action="" method="POST" novalidate>
            <?= champCsrf() ?>
            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input type="text" class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                     id="email" name="email" value="<?= e($email) ?>" placeholder="exemple@mail.com">
              <div class="ub-erreur" id="erreur-email"><?= e($erreurs['email'] ?? '') ?></div>
            </div>
            <div class="mb-3">
              <label for="motDePasse" class="form-label">Mot de passe</label>
              <input type="password" class="form-control <?= isset($erreurs['motDePasse']) ? 'is-invalid' : '' ?>"
                     id="motDePasse" name="motDePasse">
              <div class="ub-erreur" id="erreur-motDePasse"><?= e($erreurs['motDePasse'] ?? '') ?></div>
            </div>
            <div class="mb-3 text-end">
              <a href="MotDePasseOublie.php">Mot de passe oublié ?</a>
            </div>
            <button type="submit" class="ub-btn">Se connecter</button>
          </form>

          <!-- Se connecter SANS mot de passe -->
          <div class="ub-separateur"><span>ou sans mot de passe</span></div>
          <a href="ConnexionCode.php" class="ub-btn-alt ub-btn-code">
            <i class="bi bi-envelope-paper"></i> Recevoir un code par email <small>(Gmail, iCloud…)</small>
          </a>
          <a href="connexionQr.php" class="ub-btn-alt mt-2">
            <i class="bi bi-qr-code-scan"></i> Se connecter avec mon téléphone <small>(QR code)</small>
          </a>
          <button type="button" id="btnPasskeyConnexion" class="ub-btn-alt mt-2">
            <i class="bi bi-fingerprint"></i> Face ID / empreinte (clé d'accès)
          </button>
          <div id="passkeyMessage" hidden></div>
          <?php require __DIR__ . '/partials/boutonsFournisseurs.php'; ?>

          <p class="text-center mt-4 mb-0">
            Pas de compte ? <a href="inscription.php">S'inscrire</a>
          </p>
        </div>

      </div>
    </section>
    <script src="assets/js/validation-utilisateurs.js"></script>
    <script src="assets/js/passkey.js"></script>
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