<?php
/*
 * Bas de page commun des pages du module Utilisateurs (variable : $jsSupp)
 */
?>
<?php foreach ($jsSupp ?? [] as $js): ?>    <script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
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