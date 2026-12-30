<?php
/* Contenu de listeTemoignages.php — variables : $temoignages, $filtre, $flash */
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Modération des témoignages</h1>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-success">Témoignages (<?= count($temoignages) ?>)</h6>
    </div>
    <div class="card-body">
        <div class="btn-group btn-group-sm mb-3">
            <a href="listeTemoignages.php?statut=tous" class="btn btn-outline-secondary <?= $filtre === 'tous' ? 'active' : '' ?>">Tous</a>
            <a href="listeTemoignages.php?statut=en_attente" class="btn btn-outline-warning <?= $filtre === 'en_attente' ? 'active' : '' ?>">En attente</a>
            <a href="listeTemoignages.php?statut=valide" class="btn btn-outline-success <?= $filtre === 'valide' ? 'active' : '' ?>">Validés</a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Auteur</th>
                        <th>Région</th>
                        <th>Variété</th>
                        <th>Note</th>
                        <th>Témoignage</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($temoignages)): ?>
                        <tr><td colspan="9" class="text-center">Aucun témoignage.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($temoignages as $t): ?>
                        <tr>
                            <td><?= e($t['id']) ?></td>
                            <td><?= e($t['author']) ?></td>
                            <td><?= e($t['region']) ?></td>
                            <td><?= e($t['variety_name']) ?></td>
                            <td><?= str_repeat('★', (int) $t['rating']) . str_repeat('☆', 5 - (int) $t['rating']) ?></td>
                            <td style="max-width:320px;"><?= e(mb_strimwidth($t['text'], 0, 120, '…')) ?></td>
                            <td>
                                <?php if ($t['status'] === 'Validé'): ?>
                                    <span class="badge badge-success">Validé</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">En attente</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($t['created_at']) ?></td>
                            <td class="text-nowrap">
                                <?php if ($t['status'] === 'Validé'): ?>
                                    <form action="statutTemoignage.php" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                                        <input type="hidden" name="statut" value="En attente">
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Remettre en attente"><i class="fas fa-undo"></i></button>
                                    </form>
                                <?php else: ?>
                                    <form action="statutTemoignage.php" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                                        <input type="hidden" name="statut" value="Validé">
                                        <button type="submit" class="btn btn-success btn-sm" title="Valider"><i class="fas fa-check"></i></button>
                                    </form>
                                <?php endif; ?>
                                <form action="statutTemoignage.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer ce témoignage ?');">
                                    <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                                    <input type="hidden" name="supprimer" value="1">
                                    <button type="submit" class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
