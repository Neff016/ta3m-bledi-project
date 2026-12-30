<?php
/* Contenu de formVariete.php — variables : $modeEdition, $valeurs, $erreurs, $categories */
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?= $modeEdition ? 'Modifier la variété' : 'Ajouter une variété' ?></h1>
    <a href="listeVarietes.php" class="btn btn-secondary btn-sm shadow-sm">
        <i class="fas fa-arrow-left fa-sm"></i> Retour à la liste
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="POST" novalidate>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Nom de la variété *</label>
                    <input type="text" name="name" class="form-control" value="<?= e($valeurs['name']) ?>" required>
                    <?php if (!empty($erreurs['name'])): ?><small class="text-danger"><?= e($erreurs['name']) ?></small><?php endif; ?>
                </div>
                <div class="form-group col-md-3">
                    <label>Catégorie *</label>
                    <select name="cat" class="form-control">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c) ?>" <?= $valeurs['cat'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Prix (DT) *</label>
                    <input type="number" name="price" step="0.01" min="0" class="form-control"
                        value="<?= e($valeurs['price']) ?>" required>
                    <?php if (!empty($erreurs['price'])): ?><small class="text-danger"><?= e($erreurs['price']) ?></small><?php endif; ?>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Régions *</label>
                    <input type="text" name="regions" class="form-control" placeholder="Ex : Tunis, Kairouan"
                        value="<?= e($valeurs['regions']) ?>" required>
                    <?php if (!empty($erreurs['regions'])): ?><small class="text-danger"><?= e($erreurs['regions']) ?></small><?php endif; ?>
                </div>
                <div class="form-group col-md-3">
                    <label>Stock</label>
                    <input type="number" name="stock" min="0" class="form-control" value="<?= e($valeurs['stock']) ?>">
                    <?php if (!empty($erreurs['stock'])): ?><small class="text-danger"><?= e($erreurs['stock']) ?></small><?php endif; ?>
                </div>
                <div class="form-group col-md-3">
                    <label>Ventes</label>
                    <input type="number" name="sales_count" min="0" class="form-control" value="<?= e($valeurs['sales_count']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" class="form-control" rows="4" required><?= e($valeurs['description']) ?></textarea>
                <?php if (!empty($erreurs['description'])): ?><small class="text-danger"><?= e($erreurs['description']) ?></small><?php endif; ?>
            </div>

            <div class="form-group">
                <label>Image (nom du fichier, ex : blédur.jpg)</label>
                <input type="text" name="img" class="form-control" value="<?= e($valeurs['img']) ?>">
                <small class="text-muted">Laissez vide pour utiliser l'image par défaut de la variété.</small>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="fas fa-save"></i> <?= $modeEdition ? 'Enregistrer les modifications' : 'Ajouter la variété' ?>
            </button>
        </form>
    </div>
</div>
