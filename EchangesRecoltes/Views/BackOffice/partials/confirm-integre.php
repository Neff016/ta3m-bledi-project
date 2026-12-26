<?php /** Fenêtre de confirmation, ouverte par admin.js pour les formulaires qui ont « data-confirm ». */ ?>
<dialog class="er-modal" id="confirm" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <span class="er-modal-art"><?= icon('alert') ?></span>
    <h2 id="confirm-title"><?= e(t('admin.confirm_title')) ?></h2>
    <div id="confirm-text">
        <p data-confirm-text></p>
        <p class="muted" data-confirm-warning><?= e(t('admin.confirm_warning')) ?></p>
    </div>
    <div class="er-modal-actions">
        <button class="btn btn-light" type="button" data-confirm-cancel autofocus><?= e(t('admin.cancel')) ?></button>
        <button class="btn btn-danger" type="button" data-confirm-ok></button>
    </div>
</dialog>
