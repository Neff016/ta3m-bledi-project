<?php
/**
 * Liste des annonces : filtres, tri, exports et actions groupées.
 * @var array<string, string> $filters @var array<string, string> $query @var array $sort @var array $result @var string[] $categories
 */
$retour = http_build_query($query + ['p' => $result['page']]);   // pour revenir à la même liste après une action
?>
<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="admin-annonces">
    <input type="search" name="q" placeholder="<?= e(t('admin.search')) ?>" aria-label="<?= e(t('admin.search')) ?>" value="<?= e($filters['q']) ?>">
    <select name="statut" aria-label="<?= e(t('field.status')) ?>">
        <option value=""><?= e(t('admin.all_statuses')) ?></option>
        <?php foreach (Models\Annonce::STATUTS as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['statut'] === $s ? 'selected' : '' ?>><?= e(t_value('status', $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="categorie" aria-label="<?= e(t('field.category')) ?>">
        <option value=""><?= e(t('listing.all_categories')) ?></option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= e($c) ?>" <?= $filters['categorie'] === $c ? 'selected' : '' ?>><?= e(t_value('category', $c)) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="field"><span><?= e(t('admin.date_from')) ?></span> <input type="date" name="du" value="<?= e($filters['du']) ?>"></label>
    <label class="field"><span><?= e(t('admin.date_to')) ?></span> <input type="date" name="au" value="<?= e($filters['au']) ?>"></label>
    <?php require __DIR__ . '/../partials/list_filters.php'; ?>
</form>

<div class="list-head">
    <p class="muted"><?= e(tn('count.results', (int) $result['total'])) ?></p>
    <div class="actions">
        <a class="btn btn-light" href="<?= e(url('admin-annonces-csv', $query)) ?>"><?= icon('excel') ?> <?= e(t('admin.export_excel')) ?></a>
        <a class="btn btn-light" href="<?= e(url('admin-annonces-pdf', $query)) ?>"><?= icon('pdf') ?> <?= e(t('admin.report_pdf')) ?></a>
    </div>
</div>
<?php if (!$result['items']): ?>
    <section class="panel"><?= empty_state('empty', t('admin.no_listing')) ?></section>
<?php else: ?>
<?php /* Cases reliées par form="bulk" : un formulaire ne peut pas en contenir un autre. */ ?>
<form class="bulk" id="bulk" method="post" action="<?= e(url('admin-annonces-bulk')) ?>">
    <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($retour) ?>">
    <label class="check"><input type="checkbox" data-check-all> <?= e(t('admin.select_all')) ?></label>
    <span class="muted" data-bulk-count="<?= e(t('admin.selection', ['n' => '{n}'])) ?>" aria-live="polite"></span>
    <div class="actions">
        <select name="statut" aria-label="<?= e(t('field.status')) ?>">
            <?php foreach (Models\Annonce::STATUTS as $s): ?>
                <option value="<?= e($s) ?>"><?= e(t_value('status', $s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-light btn-sm" type="submit" name="action" value="status" data-confirm="<?= e(t('admin.bulk_confirm_status', ['n' => '{n}', 'status' => '{status}'])) ?>"><?= e(t('admin.change_status')) ?></button>
        <button class="btn btn-danger btn-sm" type="submit" name="action" value="delete" data-confirm="<?= e(t('admin.bulk_confirm_delete', ['n' => '{n}'])) ?>"><?= icon('trash') ?> <?= e(t('common.delete')) ?></button>
    </div>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr>
        <th><span class="sr-only"><?= e(t('admin.select_col')) ?></span></th>
        <?= sort_th('#', 'id', $sort, true) ?>
        <?= sort_th(t('field.listing'), 'titre', $sort) ?>
        <?= sort_th(t('field.author'), 'auteur', $sort) ?>
        <?= sort_th(t('field.category'), 'categorie', $sort) ?>
        <?= sort_th(t('admin.published'), 'date', $sort, true) ?>
        <?= sort_th(t('field.reports_short'), 'signalements', $sort, true) ?>
        <?= sort_th(t('field.status'), 'statut', $sort) ?>
        <th><?= e(t('common.actions')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $a): ?>
        <tr>
            <td><input type="checkbox" name="ids[]" value="<?= $a->getIdAnnonce() ?>" form="bulk" aria-label="<?= e(t('admin.select_one', ['title' => $a->getTitre()])) ?>"></td>
            <td data-label="#"><?= $a->getIdAnnonce() ?></td>
            <td><a href="<?= e(url('admin-annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></td>
            <td data-label="<?= e(t('field.author')) ?>"><?= e($a->getExtra('auteurNom')) ?></td>
            <td data-label="<?= e(t('field.category')) ?>"><?= e(t_value('category', $a->getCategorie())) ?></td>
            <td data-label="<?= e(t('admin.published')) ?>" class="nowrap"><?= e(date_fr($a->getDatePublication())) ?></td>
            <td data-label="<?= e(t('field.reports_short')) ?>"><?= $a->getNbSignalements() ?></td>
            <td data-label="<?= e(t('field.status')) ?>">
                <form class="inline" method="post" action="<?= e(url('admin-annonce-status')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>"><input type="hidden" name="retour" value="<?= e($retour) ?>">
                    <select name="statut" aria-label="<?= e(t('field.status')) ?>">
                        <?php foreach (Models\Annonce::STATUTS as $s): ?>
                            <option value="<?= e($s) ?>" <?= $a->getStatut() === $s ? 'selected' : '' ?>><?= e(t_value('status', $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-light btn-sm" type="submit"><?= e(t('common.ok')) ?></button>
                </form>
            </td>
            <td>
                <form class="inline" method="post" action="<?= e(url('admin-annonce-delete')) ?>" data-confirm="<?= e(t('admin.confirm_delete')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>"><input type="hidden" name="retour" value="<?= e($retour) ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= e(t('common.delete')) ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/pagination.php'; ?>
