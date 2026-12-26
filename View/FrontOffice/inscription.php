<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: profil.php');
    exit;
}

$utilisateurC = new UtilisateurController();
$erreurs      = [];
$valeurs      = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = [
        'nom'       => trim($_POST['nom'] ?? ''),
        'prenom'    => trim($_POST['prenom'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
    ];
    $motDePasse   = $_POST['motDePasse'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // Contrôle de saisie côté serveur
    $erreurs = $utilisateurC->validateInfos($valeurs)
             + $utilisateurC->validateMotDePasse($motDePasse, $confirmation);
    // RGPD : le consentement est obligatoire et sa date est enregistrée
    if (($_POST['consentement'] ?? '') !== '1') {
        $erreurs['consentement'] = 'Vous devez accepter la politique de confidentialité pour créer un compte.';
    }

    if (empty($erreurs)) {
        $utilisateur = new Utilisateur(
            $valeurs['nom'],
            $valeurs['prenom'],
            $valeurs['email'],
            $valeurs['telephone'],
            password_hash($motDePasse, PASSWORD_DEFAULT),   // jamais en clair
            'AGRICULTEUR',
            'ACTIF'
        );
        $idNouveau = $utilisateurC->addUtilisateur($utilisateur);
        $utilisateurC->enregistrerConsentement($idNouveau);
        setFlash('Compte créé avec succès. Vous pouvez vous connecter.');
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
  <title>Taam Bledi - Inscription</title>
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
          <h1>Inscription</h1>
        </div>

        <div class="ub-card">
          <form id="formInscription" action="" method="POST" novalidate>
            <?= champCsrf() ?>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                       id="nom" name="nom" value="<?= e($valeurs['nom']) ?>">
                <div class="ub-erreur" id="erreur-nom"><?= e($erreurs['nom'] ?? '') ?></div>
              </div>
              <div class="col-md-6 mb-3">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" class="form-control <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>"
                       id="prenom" name="prenom" value="<?= e($valeurs['prenom']) ?>">
                <div class="ub-erreur" id="erreur-prenom"><?= e($erreurs['prenom'] ?? '') ?></div>
              </div>
            </div>
            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input type="text" class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                     id="email" name="email" value="<?= e($valeurs['email']) ?>" placeholder="exemple@mail.com">
              <div class="ub-erreur" id="erreur-email"><?= e($erreurs['email'] ?? '') ?></div>
            </div>
            <div class="mb-3">
              <label for="telephone" class="form-label">Téléphone</label>
              <input type="text" class="form-control <?= isset($erreurs['telephone']) ? 'is-invalid' : '' ?>"
                     id="telephone" name="telephone" value="<?= e($valeurs['telephone']) ?>" placeholder="12345678">
              <div class="ub-erreur" id="erreur-telephone"><?= e($erreurs['telephone'] ?? '') ?></div>
            </div>
            <div class="mb-3">
              <label for="motDePasse" class="form-label">Mot de passe</label>
              <input type="password" class="form-control <?= isset($erreurs['motDePasse']) ? 'is-invalid' : '' ?>"
                     id="motDePasse" name="motDePasse">
              <small class="text-muted">8 caractères minimum, avec au moins une lettre et un chiffre.</small>
              <div class="ub-erreur" id="erreur-motDePasse"><?= e($erreurs['motDePasse'] ?? '') ?></div>
            </div>
            <div class="mb-3">
              <label for="confirmation" class="form-label">Confirmer le mot de passe</label>
              <input type="password" class="form-control <?= isset($erreurs['confirmation']) ? 'is-invalid' : '' ?>"
                     id="confirmation" name="confirmation">
              <div class="ub-erreur" id="erreur-confirmation"><?= e($erreurs['confirmation'] ?? '') ?></div>
            </div>
            <div class="mb-3 form-check">
              <input type="checkbox" class="form-check-input <?= isset($erreurs['consentement']) ? 'is-invalid' : '' ?>"
                     id="consentement" name="consentement" value="1" <?= ($_POST['consentement'] ?? '') === '1' ? 'checked' : '' ?>>
              <label class="form-check-label" for="consentement">
                J'ai lu et j'accepte la <a href="confidentialite.php" target="_blank" rel="noopener">politique de confidentialité</a>
                (données utilisées, durée de conservation, mes droits).
              </label>
              <div class="ub-erreur" id="erreur-consentement"><?= e($erreurs['consentement'] ?? '') ?></div>
            </div>
            <button type="submit" class="ub-btn">S'inscrire</button>
          </form>

          <!-- Inscription en un clic (seulement si Google / Apple sont configurés) -->
          <?php require __DIR__ . '/partials/boutonsFournisseurs.php'; ?>
          <p class="text-center mt-4 mb-0">
            Déjà un compte ? <a href="connexion.php">Se connecter</a>
          </p>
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