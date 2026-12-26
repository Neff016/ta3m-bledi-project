<?php /** Messages flash. Les succès disparaissent seuls (admin.js), les erreurs restent jusqu'au clic. @var array $flashes */ ?>
<div class="toasts er-toasts">
    <?php foreach ($flashes as $m): $erreur = $m['type'] === 'error'; ?>
        <div class="er-toast er-toast-<?= $erreur ? 'error' : 'success' ?>" role="<?= $erreur ? 'alert' : 'status' ?>">
            <?= icon($erreur ? 'alert' : 'check') ?>
            <p><?= e($m['message']) ?></p>
            <button class="icon-btn" type="button" data-toast-close aria-label="<?= e(t('admin.close')) ?>"><?= icon('close') ?></button>
        </div>
    <?php endforeach; ?>
</div>
