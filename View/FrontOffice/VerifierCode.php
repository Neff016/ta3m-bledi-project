<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Controller/MailHelper.php';

// On arrive ici seulement après avoir saisi son email
if (empty($_SESSION['reset_email'])) {
    header('Location: MotDePasseOublie.php');
    exit;
}

$utilisateurC = new UtilisateurController();
$email        = $_SESSION['reset_email'];
$erreurs      = [];
$info         = null;
const DELAI_RENVOI = 60;   // secondes à attendre avant de redemander un code

// Bouton « Renvoyer le code »
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'renvoyer') {
    $attente = DELAI_RENVOI - (time() - ($_SESSION['reset_dernier_envoi'] ?? 0));
    if ($attente > 0) {
        $erreurs['renvoi'] = "Patientez encore $attente secondes avant de demander un nouveau code.";
    } else {
        $envoi = demanderCodeParEmail($utilisateurC, $email);
        if ($envoi['ok']) {
            $info = 'Un nouveau code a été envoyé. L’ancien code ne fonctionne plus.';
        } else {
            $erreurs['renvoi'] = "L'email n'a pas pu être envoyé : " . $envoi['erreur'];
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    if ($code === '') {
        $erreurs['code'] = 'Le code est obligatoire.';
    } elseif (!preg_match('/^\d{6}$/', $code)) {
        $erreurs['code'] = 'Le code doit contenir exactement 6 chiffres.';
    } else {
        $resultat = $utilisateurC->verifierCode($email, $code);
        if ($resultat['ok']) {
            // Code correct : on autorise le changement de mot de passe pour CE compte
            $_SESSION['reset_autorise'] = $resultat['id'];
            header('Location: ReinitialiserMotDePasse.php');
            exit;
        }
        $erreurs['code'] = $resultat['erreur'];
    }
}

// Email masqué pour l'affichage : yo*******@gmail.com
[$local, $domaine] = explode('@', $email, 2) + [1 => ''];
$emailMasque = mb_substr($local, 0, 2) . str_repeat('*', max(mb_strlen($local) - 2, 3)) . '@' . $domaine;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Taam Bledi - Vérification du code</title>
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

  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="index.html" class="logo d-flex align-items-center">
        <!-- Uncomment the line below if you also wish to use an image logo -->
        <img src="assets/img/logo.png" alt="Taam Bledi">
        <!-- <h1 class="sitename">Taam Bledi</h1>  -->
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.html">Accueil</a></li>
          <li class="dropdown"><a href="about.html"><span>Découvrir</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li class="dropdown"><a href="../../Tunisie2050/index.php?page=tounes"><span>Tunisie 2050</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
                <ul>
                  <li><a href="../../Tunisie2050/index.php?page=tounes">Régions</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=carte">Carte interactive</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=cultures">Cultures menacées</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=decouvrir">Découvrir les cultures</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=comparer">Avant · Aujourd'hui · 2050</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=missions">Missions</a></li>
                  <li><a href="../../Tunisie2050/index.php?page=profil">Mon parcours 2050</a></li>
                </ul>
              </li>
              <li><a href="services.html">Produits du terroir</a></li>
              <li><a href="blog.html">Blog</a></li>
              <li><a href="about.html">À propos</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="../../EchangesRecoltes/index.php?page=annonces"><span>Échanges</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="../../EchangesRecoltes/index.php?page=annonces">Annonces</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=carte">Carte des échanges</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=annonce-create">Publier une annonce</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=mes-annonces">Mes annonces</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=mes-propositions">Mes propositions</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=messages">Messages</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="../../ta3m_bledi_front/Front_Office/index.php?page=ateliers"><span>Communauté</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="../../ta3m_bledi_front/Front_Office/index.php?page=ateliers">Ateliers</a></li>
              <li><a href="../../ta3m_bledi_front/Front_Office/index.php?page=calendrier">Calendrier des ateliers</a></li>
              <li><a href="../../ta3m_bledi_front/Front_Office/index.php?page=mes-inscriptions">Mes inscriptions</a></li>
              <li><a href="terrainsCommunaute.php">Terrains de la communauté</a></li>
              <li><a href="testimonials.html">Témoignages</a></li>
            </ul>
          </li>
          <li class="dropdown"><a href="tableauDeBord.php"><span>Mon exploitation</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="tableauDeBord.php">Tableau de bord</a></li>
              <li><a href="mesTerrains.php">Mes terrains</a></li>
              <li><a href="mesRecoltes.php">Mes récoltes</a></li>
              <li><a href="../../index.php?action=plantations">Mes plantations</a></li>
              <li><a href="../../index.php?action=suivis">Mes suivis</a></li>
              <li><a href="recommandation.php">Recommandation IA</a></li>
              <li><a href="consommationEau.php">Consommation d'eau</a></li>
              <li><a href="bilanEnvironnemental.php">Bilan environnemental</a></li>
            </ul>
          </li>
<?php require __DIR__ . '/partials/menuCompte.php'; ?>
          <li><a href="contact.html">Contact</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>

    </div>
  </header>

  <main class="main">
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Espace utilisateur</span>
          <h1>Vérification du code</h1>
        </div>

        <div class="ub-card">
          <div class="text-center mb-3">
            <i class="bi bi-envelope-check ub-icone-mail"></i>
          </div>
          <div class="alert alert-success">
            Si un compte existe avec <strong><?= e($emailMasque) ?></strong>, un code à 6 chiffres vient d'être envoyé
            par email. Il est valable <?= UtilisateurController::CODE_DUREE_MINUTES ?> minutes.
            <br><small>Pensez à regarder aussi dans le dossier <strong>Spam</strong>.</small>
          </div>
          <?php if ($info): ?>
            <div class="alert alert-info"><?= e($info) ?></div>
          <?php endif; ?>
          <?php if (isset($erreurs['renvoi'])): ?>
            <div class="alert alert-danger"><?= e($erreurs['renvoi']) ?></div>
          <?php endif; ?>

          <form id="formCode" action="" method="POST" novalidate>
            <?= champCsrf() ?>
            <div class="mb-3">
              <label for="code" class="form-label">Code reçu</label>
              <input type="text" class="form-control ub-champ-code <?= isset($erreurs['code']) ? 'is-invalid' : '' ?>"
                     id="code" name="code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••">
              <div class="ub-erreur" id="erreur-code"><?= e($erreurs['code'] ?? '') ?></div>
            </div>
            <button type="submit" class="ub-btn">Vérifier le code</button>
          </form>
          <form action="" method="POST" class="text-center mt-3 mb-0">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="renvoyer">
            Pas reçu le code ?
            <button type="submit" class="btn btn-link p-0 align-baseline ub-lien-renvoi">Renvoyer le code</button>
            · <a href="MotDePasseOublie.php">Changer d'email</a>
          </form>
        </div>

      </div>
    </section>
    <script src="assets/js/validation-utilisateurs.js"></script>
  </main>

  <footer id="footer" class="footer dark-background">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6 footer-about">
            <a href="index.html" class="logo d-flex align-items-center">
              <span class="sitename">Taam Bledi</span>
            </a>
            <p class="pt-3">La plateforme des agriculteurs tunisiens : terrains, récoltes, eau, climat, ateliers et préservation des variétés locales.</p>
            <div class="footer-contact pt-2">
              <p><i class="bi bi-geo-alt me-2"></i>ESPRIT, Ariana — Tunisie</p>
              <p><i class="bi bi-envelope me-2"></i><a href="contact.html">Nous écrire</a></p>
            </div>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Liens utiles</h4>
            <ul>
              <li><a href="index.html">Accueil</a></li>
              <li><a href="about.html">À propos</a></li>
              <li><a href="services.html">Produits</a></li>
              <li><a href="testimonials.html">Témoignages</a></li>
              <li><a href="blog.html">Blog</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Mon espace</h4>
            <ul>
              <li><a href="tableauDeBord.php">Tableau de bord</a></li>
              <li><a href="mesTerrains.php">Mes terrains</a></li>
              <li><a href="mesRecoltes.php">Mes récoltes</a></li>
              <li><a href="../../index.php?action=plantations">Mes plantations</a></li>
              <li><a href="profil.php">Mon profil</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Découvrir</h4>
            <ul>
              <li><a href="../../Tunisie2050/index.php?page=tounes">Tunisie 2050</a></li>
              <li><a href="../../ta3m_bledi_front/Front_Office/index.php?page=ateliers">Ateliers</a></li>
              <li><a href="../../EchangesRecoltes/index.php?page=annonces">Échanges de récoltes</a></li>
              <li><a href="recommandation.php">Recommandation IA</a></li>
              <li><a href="terrainsCommunaute.php">Terrains de la communauté</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Informations</h4>
            <ul>
              <li><a href="confidentialite.php">Politique de confidentialité</a></li>
              <li><a href="verifierCertificat.php">Vérifier un certificat</a></li>
              <li><a href="contact.html">Contact</a></li>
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
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

</body>

</html>