<h1><?= e(t('nav.my_listings')) ?></h1>
<p><a class="btn" href="<?= e(url('annonce-create')) ?>">+ <?= e(t('listing.publish')) ?></a>
    <?php if ($annonces): ?><a class="btn btn-light" href="<?= e(url('mes-annonces-csv')) ?>"><?= e(t('common.export_excel')) ?></a><?php endif; ?></p>
<?php if (!$annonces): ?>
    <p class="empty"><?= e(t('listing.none_mine')) ?></p>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('field.listing')) ?></th><th><?= e(t('field.quantity')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.pending')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($annonces as $a): ?>
        <tr>
            <td><a href="<?= e(url('annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></td>
            <td><?= e(qty($a->getQuantite())) ?> <?= e(t_value('unit', $a->getUnite())) ?></td>
            <td><?= status_badge($a->getStatut()) ?></td>
            <td><?= (int) $a->getExtra('nbEnAttente', 0) ?></td>
            <td class="actions">
                <?php if ($a->isActive()): ?><a class="btn btn-sm" href="<?= e(url('annonce-edit', ['id' => $a->getIdAnnonce()])) ?>"><?= e(t('common.edit')) ?></a><?php endif; ?>
                <form method="post" action="<?= e(url('annonce-delete')) ?>" data-confirm="<?= e(t('listing.confirm_delete')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= e(t('common.delete')) ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
