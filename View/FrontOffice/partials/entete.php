<?php
/*
 * EN-TÊTE DU SITE (logo + menu) — un seul fichier pour toutes les pages du site et des modules.
 * Le menu lui-même est dans partials/menu.php.
 */
require_once __DIR__ . '/racine.php';
?>
  <header id="header" class="header d-flex align-items-center position-relative">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="<?= tb_racine() ?>/View/FrontOffice/index.php" class="logo d-flex align-items-center">
        <img src="<?= tb_racine() ?>/View/FrontOffice/assets/img/logo.png" alt="Taam Bledi">
      </a>

<?php require __DIR__ . '/menu.php'; ?>

    </div>
  </header>
