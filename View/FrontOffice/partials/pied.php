<?php
/*
 * PIED DE PAGE DU SITE — un seul fichier pour toutes les pages (site, Tunisie 2050, Ateliers, Échanges, Plantations).
 * Liens absolus : marche depuis n'importe quel dossier.
 */
require_once __DIR__ . '/racine.php';

(static function (): void {
    $R  = tb_racine();
    $FO = $R . '/View/FrontOffice/';
    $tr = fn(string $t): string => function_exists('te') ? te($t) : htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $colonnes = [
        'Découvrir' => [['Accueil', $FO . 'index.php'], ['À propos', $FO . 'about.php'], ['Produits du terroir', $FO . 'services.php'],
                        ['Tunisie 2050', $R . '/Tunisie2050/index.php?page=tounes'], ['Blog', $FO . 'blog.php']],
        'Communauté' => [['Échanges de récoltes', $R . '/EchangesRecoltes/index.php?page=annonces'], ['Ateliers', $R . '/Ateliers/Front_Office/index.php?page=ateliers'],
                         ['Terrains de la communauté', $FO . 'terrainsCommunaute.php'], ['Témoignages', $FO . 'testimonials.php']],
        'Mon exploitation' => [['Tableau de bord', $FO . 'tableauDeBord.php'], ['Mes terrains', $FO . 'mesTerrains.php'], ['Mes récoltes', $FO . 'mesRecoltes.php'],
                               ['Mes plantations', $R . '/index.php?action=plantations'], ['Mon profil', $FO . 'profil.php']],
        'Informations' => [['Politique de confidentialité', $FO . 'confidentialite.php'], ['Vérifier un certificat', $FO . 'verifierCertificat.php'], ['Contact', $FO . 'contact.php']],
    ];
    ?>
  <footer id="footer" class="footer dark-background">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6 footer-about">
            <a href="<?= $FO ?>index.php" class="logo d-flex align-items-center"><span class="sitename">Taam Bledi</span></a>
            <p class="pt-3"><?= $tr('La plateforme des agriculteurs tunisiens : terrains, récoltes, eau, climat, ateliers et préservation des variétés locales.') ?></p>
            <div class="footer-contact pt-2">
              <p><i class="bi bi-geo-alt me-2"></i><?= $tr('ESPRIT, Ariana — Tunisie') ?></p>
              <p><i class="bi bi-envelope me-2"></i><a href="<?= $FO ?>contact.php"><?= $tr('Nous écrire') ?></a></p>
            </div>
          </div>
<?php foreach ($colonnes as $titre => $liens): ?>
          <div class="col-lg-2 col-md-3 footer-links">
            <h4><?= $tr($titre) ?></h4>
            <ul>
<?php foreach ($liens as [$l, $u]): ?>
              <li><a href="<?= htmlspecialchars($u) ?>"><?= $tr($l) ?></a></li>
<?php endforeach; ?>
            </ul>
          </div>
<?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="copyright text-center">
      <div class="container">
        <div>© <?= date('Y') ?> <strong>Taam Bledi</strong> — <?= $tr('Projet Web 2A, ESPRIT. Tous droits réservés.') ?></div>
        <div class="credits small opacity-75"><?= $tr('Modèle graphique') ?> : <a href="https://bootstrapmade.com/">BootstrapMade</a> · <?= $tr('Cartes') ?> : © OpenStreetMap</div>
      </div>
    </div>
  </footer>
<?php
})();
