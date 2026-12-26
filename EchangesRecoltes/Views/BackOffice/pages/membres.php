<?php
/**
 * Liste des membres (lecture seule).
 * @var array<string, string> $filters @var array<string, string> $query @var array $sort @var array $result
 */
?>
<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="admin-membres">
    <input type="search" name="q" placeholder="<?= e(t('admin.search_member')) ?>" aria-label="<?= e(t('admin.search_member')) ?>" value="<?= e($filters['q']) ?>">
    <?php require __DIR__ . '/../partials/list_filters.php'; ?>
</form>

<div class="list-head"><p class="muted"><?= e(tn('count.results', (int) $result['total'])) ?></p></div>
<?php if (!$result['items']): ?>
    <section class="panel"><?= empty_state('members', t('admin.no_member')) ?></section>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr>
        <?= sort_th(t('field.member'), 'nom', $sort) ?>
        <?= sort_th(t('field.email'), 'email', $sort) ?>
        <?= sort_th(t('field.city'), 'ville', $sort) ?>
        <?= sort_th(t('field.role'), 'role', $sort) ?>
        <?= sort_th(t('nav.listings'), 'annonces', $sort, true) ?>
        <?= sort_th(t('admin.all_proposals'), 'propositions', $sort, true) ?>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $m): ?>
        <tr>
            <td><a href="<?= e(url('admin-membre', ['id' => $m->getIdUtilisateur()])) ?>"><?= e($m->getNomComplet()) ?></a></td>
            <td data-label="<?= e(t('field.email')) ?>"><bdi><?= e($m->getEmail()) ?></bdi></td>
            <td data-label="<?= e(t('field.city')) ?>"><?= e($m->getVille()) ?></td>
            <td data-label="<?= e(t('field.role')) ?>"><?= e(t_value('role', $m->getRole())) ?></td>
            <td data-label="<?= e(t('nav.listings')) ?>"><?= (int) $m->getExtra('nbAnnonces') ?></td>
            <td data-label="<?= e(t('admin.all_proposals')) ?>"><?= (int) $m->getExtra('nbPropositions') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/pagination.php'; ?>
