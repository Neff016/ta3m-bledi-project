<?php
/* Pied de page = celui du site Taam Bledi (+ boutons flottants du module) */
$site = fn(string $page) => e(site_url('FrontOffice/' . $page));
?>
<footer id="footer" class="footer dark-background">
  <div class="footer-top">
    <div class="container">
      <div class="row gy-4">
        <div class="col-lg-5 col-md-6 footer-about">
          <a href="<?= $site('index.html') ?>" class="logo d-flex align-items-center">
            <span class="sitename">Taam Bledi</span>
          </a>
          <p class="pt-3">La plateforme des agriculteurs tunisiens : terrains, récoltes, météo, traçabilité et conseils.</p>
        </div>
        <div class="col-lg-3 col-md-3 footer-links">
          <h4>Tunisie 2050</h4>
          <ul>
            <li><a href="<?= e(url(['page' => 'tounes'])) ?>">Régions</a></li>
            <li><a href="<?= e(url(['page' => 'carte'])) ?>">Carte interactive</a></li>
            <li><a href="<?= e(url(['page' => 'cultures'])) ?>">Cultures menacées</a></li>
          </ul>
        </div>
        <div class="col-lg-4 col-md-3 footer-links">
          <h4>Terrains &amp; Récoltes</h4>
          <ul>
            <li><a href="<?= $site('tableauDeBord.php') ?>">Tableau de bord</a></li>
            <li><a href="<?= $site('mesTerrains.php') ?>">Mes terrains</a></li>
            <li><a href="<?= $site('mesRecoltes.php') ?>">Mes récoltes</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  <div class="copyright text-center">
    <div class="container">
      © <?= date('Y') ?> <strong>Taam Bledi</strong> — Projet Web 2A, ESPRIT
      <div class="credits small">Cartes : © OpenStreetMap · Designed by <a href="https://bootstrapmade.com/">BootstrapMade</a></div>
    </div>
  </div>
</footer>

<!-- Floating helpers: feedback + back to top -->
<button type="button" class="tb-fab tb-fab-feedback" id="tbFeedbackBtn" data-i18n-title="fb.open" title="Envoyer une suggestion" aria-label="Envoyer une suggestion">
  <i class="bi bi-chat-heart"></i><span data-i18n="fb.short">Avis</span>
</button>
<button type="button" class="tb-fab tb-fab-top" id="tbTopBtn" data-i18n-title="common.top" title="Haut de page" aria-label="Haut de page">
  <i class="bi bi-arrow-up"></i>
</button>
<div class="tb-toasts" id="tbToasts" aria-live="polite"></div>
