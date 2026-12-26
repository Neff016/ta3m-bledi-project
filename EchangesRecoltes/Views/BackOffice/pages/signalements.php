<?php
/**
 * Annonces signalées : qui les a signalées, quand, et actions de modération.
 * @var array<string, string> $filters @var array<string, string> $query @var array $sort @var array $result @var array $reports
 */
$retour = http_build_query($query + ['p' => $result['page']]);   // pour revenir à la même liste après une action
?>
<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="admin-signalements">
    <input type="search" name="q" placeholder="<?= e(t('admin.search')) ?>" aria-label="<?= e(t('admin.search')) ?>" value="<?= e($filters['q']) ?>">
    <select name="statut" aria-label="<?= e(t('field.status')) ?>">
        <option value=""><?= e(t('admin.all_statuses')) ?></option>
        <?php foreach (Models\Annonce::STATUTS as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['statut'] === $s ? 'selected' : '' ?>><?= e(t_value('status', $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <?php require __DIR__ . '/../partials/list_filters.php'; ?>
</form>

<div class="list-head">
    <p class="muted"><?= e(tn('count.results', (int) $result['total'])) ?></p>
    <p class="muted"><?= e(t('admin.reports_note')) ?></p>
</div>
<?php if (!$result['items']): ?>
    <section class="panel"><?= $query ? empty_state('flag', t('admin.no_listing')) : empty_state('check', t('admin.none_reported')) ?></section>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr>
        <?= sort_th(t('field.listing'), 'titre', $sort) ?>
        <?= sort_th(t('field.author'), 'auteur', $sort) ?>
        <?= sort_th(t('field.reports'), 'signalements', $sort, true) ?>
        <th><?= e(t('admin.reported_by')) ?></th>
        <?= sort_th(t('field.status'), 'statut', $sort) ?>
        <th><?= e(t('common.actions')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $a): ?>
        <tr>
            <td><a href="<?= e(url('admin-annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></td>
            <td data-label="<?= e(t('field.author')) ?>"><?= e($a->getExtra('auteurNom')) ?></td>
            <td data-label="<?= e(t('field.reports')) ?>"><?= $a->getNbSignalements() ?></td>
            <td data-label="<?= e(t('admin.reported_by')) ?>">
                <ul class="reporters">
                    <?php foreach ($reports[$a->getIdAnnonce()] ?? [] as $r): ?>
                        <li><a href="<?= e(url('admin-membre', ['id' => $r['idUtilisateur']])) ?>"><?= e($r['nom']) ?></a> <bdi class="muted nowrap"><?= e(datetime_fr($r['date'])) ?></bdi></li>
                    <?php endforeach; ?>
                </ul>
            </td>
            <td data-label="<?= e(t('field.status')) ?>"><?= status_badge($a->getStatut()) ?></td>
            <td><div class="actions">
                <?php if ($a->getStatut() === 'signalée'): ?>
                <form method="post" action="<?= e(url('admin-annonce-status')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>"><input type="hidden" name="statut" value="active">
                    <input type="hidden" name="from" value="signalements"><input type="hidden" name="retour" value="<?= e($retour) ?>">
                    <button class="btn btn-light btn-sm" type="submit"><?= icon('restore') ?> <?= e(t('admin.reactivate')) ?></button>
                </form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('admin-annonce-delete')) ?>" data-confirm="<?= e(t('admin.confirm_delete_reported')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>">
                    <input type="hidden" name="from" value="signalements"><input type="hidden" name="retour" value="<?= e($retour) ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> <?= e(t('common.delete')) ?></button>
                </form>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/pagination.php'; ?>
