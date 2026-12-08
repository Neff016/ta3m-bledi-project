<?php
/* Contenu de la page listeVarietes.php — variables : $varieties, $recherche, $cat, $flash */
$categories = ['Tous', 'Céréales', 'Oliviers', 'Fruits', 'Légumes', 'Plantes'];
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Gestion des variétés</h1>
    <a href="formVariete.php" class="btn btn-success btn-sm shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Ajouter une variété
    </a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-success">Liste des variétés (<?= count($varieties) ?>)</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="form-inline mb-3">
            <input type="text" name="q" class="form-control form-control-sm mr-2" placeholder="Rechercher…"
                value="<?= e($recherche) ?>">
            <select name="cat" class="form-control form-control-sm mr-2">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c) ?>" <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            <a href="listeVarietes.php" class="btn btn-secondary btn-sm ml-2">Réinitialiser</a>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Régions</th>
                        <th>Prix (DT)</th>
                        <th>Stock</th>
                        <th>Ventes</th>
                        <th>Ajouté par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($varieties)): ?>
                        <tr><td colspan="9" class="text-center">Aucune variété.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($varieties as $v): ?>
                        <tr>
                            <td><?= e($v['id']) ?></td>
                            <td><?= e($v['name']) ?></td>
                            <td><?= e($v['cat']) ?></td>
                            <td><?= e($v['regions']) ?></td>
                            <td><strong><?= number_format((float) $v['price'], 2, ',', ' ') ?></strong></td>
                            <td><?= e($v['stock']) ?></td>
                            <td><?= e($v['sales_count']) ?></td>
                            <td><?= e($v['created_by_role']) ?></td>
                            <td class="text-nowrap">
                                <a href="formVariete.php?id=<?= e($v['id']) ?>" class="btn btn-warning btn-sm" title="Modifier"><i class="fas fa-edit"></i></a>
                                <form action="supprimerVariete.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer cette variété ?');">
                                    <input type="hidden" name="id" value="<?= e($v['id']) ?>">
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
