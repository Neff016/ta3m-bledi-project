<script src="<?= e(site_url('FrontOffice/assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script>
  window.TAAM = <?= json_encode(taam_boot(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= FO_URL ?>assets/js/taam-app.js"></script>
<?php if (!empty($pageScript)): ?>
<script src="<?= FO_URL ?>assets/js/pages/<?= e($pageScript) ?>.js"></script>
<?php endif; ?>
<!-- Langue FR/EN/AR, mode sombre et notifications : les mêmes que sur tout le site -->
<script src="<?= e(site_url('FrontOffice/assets/js/outils-site.js')) ?>"></script>
<script>
  // Menu du site (même comportement que main.js du site) : bouton mobile + sous-menus
  (function () {
    var bouton = document.querySelector('.mobile-nav-toggle');
    if (bouton) bouton.addEventListener('click', function () {
      document.body.classList.toggle('mobile-nav-active');
      bouton.classList.toggle('bi-list'); bouton.classList.toggle('bi-x');
    });
    document.querySelectorAll('.navmenu .toggle-dropdown').forEach(function (fleche) {
      fleche.addEventListener('click', function (ev) {
        ev.preventDefault();
        fleche.parentNode.classList.toggle('active');
        fleche.parentNode.nextElementSibling.classList.toggle('dropdown-active');
        ev.stopImmediatePropagation();
      });
    });
  })();
</script>
