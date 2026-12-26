<h1><?= e(t('nav.my_proposals')) ?></h1>
<?php if (!$propositions): ?>
    <p class="empty"><?= e(t('exchange.none_mine')) ?> <a href="<?= e(url('annonces')) ?>"><?= e(t('exchange.browse')) ?></a></p>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('field.listing')) ?></th><th><?= e(t('exchange.my_offer')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('common.date')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($propositions as $p): ?>
        <tr>
            <td><a href="<?= e(url('annonce', ['id' => $p->getIdAnnonce()])) ?>"><?= e($p->getExtra('annonceTitre')) ?></a></td>
            <td><?= e($p->getOffre()) ?></td>
            <td><?= status_badge($p->getStatut()) ?></td>
            <td><?= e(date_fr($p->getDateProposition())) ?></td>
            <td>
                <?php if ($p->isPending()): ?>
                    <form method="post" action="<?= e(url('proposition-cancel')) ?>" data-confirm="<?= e(t('exchange.confirm_withdraw')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getIdProposition() ?>">
                        <button class="btn btn-light btn-sm" type="submit"><?= e(t('exchange.withdraw')) ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
