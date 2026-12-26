<?php $racine = Config::siteBase(); $site = fn(string $page) => e($racine . '/View/FrontOffice/' . $page); ?>
<footer id="footer" class="footer dark-background">
  <div class="footer-top">
    <div class="container">
      <div class="row gy-4">
        <div class="col-lg-5 col-md-6 footer-about">
          <a href="<?= $site('index.html') ?>" class="logo d-flex align-items-center"><span class="sitename">Taam Bledi</span></a>
          <p class="pt-3">Échangez vos surplus de récolte, de graines et de plants avec les agriculteurs de toute la Tunisie.</p>
        </div>
        <div class="col-lg-3 col-md-3 footer-links">
          <h4>Échanges</h4>
          <ul>
            <li><a href="<?= e(url('annonces')) ?>">Annonces</a></li>
            <li><a href="<?= e(url('carte')) ?>">Carte des échanges</a></li>
            <li><a href="<?= e(url('annonce-create')) ?>">Publier une annonce</a></li>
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
    <div class="container">© <?= date('Y') ?> <strong>Taam Bledi</strong> — Projet Web 2A, ESPRIT</div>
  </div>
</footer>
