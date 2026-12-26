<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/BadgeController.php';
require_once __DIR__ . '/../../Config/config.php';

$idUtilisateur = requireLogin();
$badges        = (new BadgeController())->badgesDeUtilisateur($idUtilisateur);

$obtenus = array_filter($badges, fn($b) => $b['dateAttribution'] !== null);
$pointsBadges = array_sum(array_map(fn($b) => (int) $b['points'], $obtenus));

// Points fidélité (adoption de graines, module Musée) — table créée par adoption.php
$pdo = config::getConnexion();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS utilisateur_points (
       id INT AUTO_INCREMENT PRIMARY KEY,
       idUtilisateur INT NOT NULL,
       points INT NOT NULL,
       motif VARCHAR(255) NOT NULL,
       dateAttribution DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
       INDEX idx_up_user (idUtilisateur)
     ) ENGINE=InnoDB"
);
$stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM utilisateur_points WHERE idUtilisateur = ?');
$stmt->execute([$idUtilisateur]);
$pointsFidelite = (int) $stmt->fetchColumn();

$points = $pointsBadges + $pointsFidelite;
$promoDisponible = $pointsFidelite >= 10;   // 10 points = 10 % sur le prochain achat

// Niveaux selon le total de points
$niveaux = [0 => 'Graine', 20 => 'Pousse', 50 => 'Jeune arbre', 100 => 'Arbre fruitier', 200 => 'Gardien de la terre'];
$niveauActuel = 'Graine';
$prochainSeuil = null;
foreach ($niveaux as $seuil => $nom) {
    if ($points >= $seuil) {
        $niveauActuel = $nom;
        $seuilActuel  = $seuil;
    } elseif ($prochainSeuil === null) {
        $prochainSeuil = $seuil;
    }
}
$progression = $prochainSeuil === null ? 100
    : (int) round(($points - $seuilActuel) / ($prochainSeuil - $seuilActuel) * 100);

// Badges à gagner, du plus facile (moins de points) au plus difficile
$aGagner = array_values(array_filter($badges, fn($b) => $b['dateAttribution'] === null));
usort($aGagner, fn($a, $b) => $a['points'] <=> $b['points']);
$prochainBadge = $aGagner[0] ?? null;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Taam Bledi - Mes badges</title>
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
          <h1>Mes badges</h1>
        </div>

        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <p class="text-center mb-5">
          <?php if (count($obtenus) === 0 && $pointsFidelite === 0): ?>
            Vous n'avez pas encore de badge. Ajoutez vos premières plantations pour en gagner !
          <?php else: ?>
            Vous avez obtenu <strong><?= count($obtenus) ?> badge<?= count($obtenus) > 1 ? 's' : '' ?></strong>
            et <strong><?= $pointsFidelite ?> point<?= $pointsFidelite > 1 ? 's' : '' ?> de fidélité</strong>
            (<?= $points ?> points au total). Continuez comme ça !
            <br><small class="text-muted">Chaque badge obtenu a un certificat vérifiable (QR code) à imprimer ou à partager.
              <a href="verifierCertificat.php">Vérifier un certificat</a></small>
          <?php endif; ?>
        </p>

        <?php if ($promoDisponible): ?>
          <div class="alert alert-success text-center" role="alert">
            <i class="bi bi-stars"></i>
            <strong>Bonus débloqué :</strong> vous avez <?= $pointsFidelite ?> points de fidélité.
            Vous pouvez utiliser votre promotion de <strong>10 %</strong> sur votre prochain achat.
          </div>
        <?php endif; ?>

        <?php if (empty($badges)): ?>
          <div class="ub-card text-center">Aucun badge n'existe encore.</div>
        <?php else: ?>
          <div class="row g-4">
            <?php foreach ($badges as $b): ?>
              <?php $obtenu = $b['dateAttribution'] !== null; ?>
              <div class="col-md-4 col-lg-3">
                <div class="ub-badge <?= $obtenu ? '' : 'ub-badge-verrouille' ?>">
                  <?php if (!empty($b['icone'])): ?>
                    <img src="assets/img/uploads/badges/<?= e($b['icone']) ?>" alt="<?= e($b['nom']) ?>" class="ub-badge-icone">
                  <?php else: ?>
                    <i class="bi <?= $obtenu ? 'bi-award-fill' : 'bi-lock' ?> ub-badge-defaut"></i>
                  <?php endif; ?>
                  <h5 class="mt-3"><?= e($b['nom']) ?></h5>
                  <p><?= e($b['description']) ?></p>
                  <span class="ub-points"><?= e($b['points']) ?> pts</span>
                  <small class="d-block text-muted mt-2">
                    <?= $obtenu
                        ? 'Obtenu le ' . e(date('d/m/Y', strtotime($b['dateAttribution'])))
                        : 'Pas encore obtenu : ' . e($b['critere']) ?>
                  </small>
                  <?php if ($obtenu): ?>
                    <a href="certificat.php?attribution=<?= (int) $b['idAttribution'] ?>" class="btn btn-sm btn-outline-success mt-3">
                      <i class="bi bi-patch-check"></i> Certificat
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- ===== Comment gagner des points ? ===== -->
        <h2 class="text-center mt-5 mb-4" id="gagner-points">Comment gagner des points ?</h2>

        <!-- Niveau -->
        <div class="gp-niveau mb-4">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <small class="text-muted">Votre niveau</small>
              <p class="gp-niveau-nom"><i class="bi bi-tree"></i> <?= e($niveauActuel) ?></p>
            </div>
            <strong><?= $points ?> pts</strong>
          </div>
          <div class="gp-barre"><div style="width: <?= $progression ?>%"></div></div>
          <small class="text-muted">
            <?= $prochainSeuil === null
                ? 'Niveau maximum atteint, bravo !'
                : 'Encore ' . ($prochainSeuil - $points) . ' points pour le niveau « ' . e($niveaux[$prochainSeuil]) . ' ».' ?>
          </small>
          <div class="gp-niveaux mt-3">
            <?php foreach ($niveaux as $seuil => $nom): ?>
              <span class="<?= $points >= $seuil ? 'atteint' : '' ?>"><?= e($nom) ?> (<?= $seuil ?>)</span>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 3 étapes -->
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="gp-etape"><span class="gp-num">1</span><h6>Faites l'action</h6>
              <p class="text-muted small mb-0">Chaque badge a un critère : une plantation, un échange, un atelier…</p></div>
          </div>
          <div class="col-md-4">
            <div class="gp-etape"><span class="gp-num">2</span><h6>Badge attribué</h6>
              <p class="text-muted small mb-0">L'administrateur vérifie votre activité et vous attribue le badge.</p></div>
          </div>
          <div class="col-md-4">
            <div class="gp-etape"><span class="gp-num">3</span><h6>Points gagnés</h6>
              <p class="text-muted small mb-0">Les points du badge s'ajoutent à votre total et vous montez de niveau.</p></div>
          </div>
        </div>

        <?php if ($prochainBadge): ?>
          <div class="gp-prochain mb-4">
            <i class="bi bi-lightbulb"></i> <strong>Prochain badge conseillé :</strong>
            « <?= e($prochainBadge['nom']) ?> » — <?= e($prochainBadge['critere']) ?>
            (<strong>+<?= e($prochainBadge['points']) ?> pts</strong>)
          </div>
        <?php endif; ?>

        <!-- Tableau : badge → comment l'obtenir → points -->
        <?php if (!empty($badges)): ?>
          <div class="gp-table table-responsive">
            <table class="table">
              <thead>
                <tr><th>Badge</th><th>Comment l'obtenir</th><th class="text-center">Points</th><th class="text-center">État</th></tr>
              </thead>
              <tbody>
                <?php foreach ($badges as $b): ?>
                  <tr>
                    <td><strong><?= e($b['nom']) ?></strong></td>
                    <td><?= e($b['critere']) ?><small class="d-block text-muted"><?= e($b['description']) ?></small></td>
                    <td class="text-center"><span class="ub-points">+<?= e($b['points']) ?></span></td>
                    <td class="text-center">
                      <?= $b['dateAttribution'] !== null
                          ? '<span class="text-success"><i class="bi bi-check-circle-fill"></i> Obtenu</span>'
                          : '<span class="text-muted"><i class="bi bi-hourglass"></i> À faire</span>' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      </div>
    </section>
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