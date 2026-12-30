<?php
/* Pied de page = celui du site Taam Bledi (+ boutons flottants du module) */
$site = fn(string $page) => e(site_url('FrontOffice/' . $page));
?>
<?php require dirname(__DIR__, 4) . '/View/FrontOffice/partials/pied.php'; ?>

<!-- Floating helpers: feedback + back to top -->
<button type="button" class="tb-fab tb-fab-feedback" id="tbFeedbackBtn" data-i18n-title="fb.open" title="Envoyer une suggestion" aria-label="Envoyer une suggestion">
  <i class="bi bi-chat-heart"></i><span data-i18n="fb.short">Avis</span>
</button>
<button type="button" class="tb-fab tb-fab-top" id="tbTopBtn" data-i18n-title="common.top" title="Haut de page" aria-label="Haut de page">
  <i class="bi bi-arrow-up"></i>
</button>
<div class="tb-toasts" id="tbToasts" aria-live="polite"></div>
