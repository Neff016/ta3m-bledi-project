<?php
/*
 * Bas de page commun du module Terrains et Récoltes
 * Facultatif : $avecCarte (Leaflet), $jsSupp (liste de fichiers JS)
 */
?>
  </main>

  <?php require __DIR__ . '/pied.php'; ?>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>   <!-- utilisé par main.js -->
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <?php if (!empty($avecCarte)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <?php endif; ?>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>
  <script src="assets/js/terrains-commun.js"></script>
  <script src="assets/js/hors-ligne.js"></script>
  <?php foreach ($jsSupp ?? [] as $js): ?>
    <script src="<?= e($js) ?>"></script>
  <?php endforeach; ?>

</body>

</html>
