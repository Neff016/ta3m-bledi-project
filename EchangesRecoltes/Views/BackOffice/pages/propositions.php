<?php
/**
 * Toutes les propositions d'échange (lecture seule).
 * @var array<string, string> $filters @var array<string, string> $query @var array $sort @var array $result
 */
?>
<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="admin-propositions">
    <input type="search" name="annonce" placeholder="<?= e(t('admin.listing_title')) ?>" aria-label="<?= e(t('admin.listing_title')) ?>" value="<?= e($filters['annonce']) ?>">
    <select name="statut" aria-label="<?= e(t('field.status')) ?>">
        <option value=""><?= e(t('admin.all_statuses')) ?></option>
        <?php foreach (Models\Proposition::STATUTS as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['statut'] === $s ? 'selected' : '' ?>><?= e(t_value('status', $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="field"><span><?= e(t('admin.date_from')) ?></span> <input type="date" name="du" value="<?= e($filters['du']) ?>"></label>
    <label class="field"><span><?= e(t('admin.date_to')) ?></span> <input type="date" name="au" value="<?= e($filters['au']) ?>"></label>
    <?php require __DIR__ . '/../partials/list_filters.php'; ?>
</form>

<div class="list-head"><p class="muted"><?= e(tn('count.results', (int) $result['total'])) ?></p></div>
<?php if (!$result['items']): ?>
    <section class="panel"><?= empty_state('exchange', t($query ? 'admin.no_proposal_found' : 'admin.no_proposals')) ?></section>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr>
        <?= sort_th(t('field.listing'), 'annonce', $sort) ?>
        <?= sort_th(t('field.member'), 'auteur', $sort) ?>
        <th><?= e(t('field.offer')) ?></th>
        <th><?= e(t('field.message')) ?></th>
        <?= sort_th(t('common.date'), 'date', $sort, true) ?>
        <?= sort_th(t('field.status'), 'statut', $sort) ?>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $p): ?>
        <tr>
            <td><a href="<?= e(url('admin-annonce', ['id' => $p->getIdAnnonce()])) ?>"><?= e($p->getExtra('annonceTitre')) ?></a></td>
            <td data-label="<?= e(t('field.member')) ?>"><a href="<?= e(url('admin-membre', ['id' => $p->getIdUtilisateur()])) ?>"><?= e($p->getExtra('auteurNom')) ?></a></td>
            <td data-label="<?= e(t('field.offer')) ?>"><bdi><?= e($p->getOffre()) ?></bdi></td>
            <td data-label="<?= e(t('field.message')) ?>"><bdi><?= e($p->getMessage()) ?></bdi></td>
            <td data-label="<?= e(t('common.date')) ?>" class="nowrap"><?= e(date_fr($p->getDateProposition())) ?></td>
            <td data-label="<?= e(t('field.status')) ?>"><?= status_badge($p->getStatut()) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/pagination.php'; ?>
