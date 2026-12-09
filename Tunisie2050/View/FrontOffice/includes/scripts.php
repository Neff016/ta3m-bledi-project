<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  window.TAAM = <?= json_encode(taam_boot(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= FO_URL ?>assets/js/taam-app.js"></script>
<?php if (!empty($pageScript)): ?>
<script src="<?= FO_URL ?>assets/js/pages/<?= e($pageScript) ?>.js"></script>
<?php endif; ?>
