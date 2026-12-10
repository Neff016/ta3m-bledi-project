<?php $e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); $entryPoint = $entryPoint ?? 'index.php'; ?>
<?php $demoMode = $demoMode ?? false; ?>
<?php $today = date('Y-m-d'); ?>
<?php
$selectedPlantationDate = '';
foreach ($plantations as $p) {
    if ((string) ($old['idPlantation'] ?? '') === (string) $p['idPlantation']) {
        $selectedPlantationDate = substr((string) $p['dateCreation'], 0, 10);
        break;
    }
}
?>
<?php if ($flash): ?><div class="flash flash-success" role="status"><?= $e($flash) ?></div><?php endif; ?>
<section class="page-hero page-hero-compact"><div><p class="eyebrow">Taam Bledi — Back Office</p><h1>Suivis des plantations</h1><p>Les états et les compteurs proviennent des suivis enregistrés.</p></div></section>
<section class="stats-grid admin-plantation-stats" aria-label="Statistiques réelles">
<article class="stat-card"><span>Plantations</span><strong><?= (int) $stats['plantations'] ?></strong></article>
<article class="stat-card"><span>Suivis réalisés</span><strong><?= (int) $stats['suivis'] ?></strong></article>
<article class="stat-card"><span>En bon état</span><strong class="status-text-good"><?= (int) $stats['bon'] ?></strong></article>
<article class="stat-card"><span>État moyen</span><strong class="status-text-medium"><?= (int) $stats['moyen'] ?></strong></article>
<article class="stat-card"><span>À surveiller</span><strong class="status-text-watch"><?= (int) $stats['surveiller'] ?></strong></article>
<?php if ($demoMode): ?><article class="stat-card"><span>Mesures de hauteur</span><strong><?= (int) $stats['mesuresHauteur'] ?></strong></article><?php endif; ?>
<article class="stat-card"><span>Cultures au catalogue</span><strong><?= (int) $stats['culturesCatalogue'] ?></strong></article>
</section>
<?php if ($suivis): ?><section class="form-panel"><h2>Modifier un suivi</h2><ul><?php foreach ($suivis as $item): ?><li><a href="<?= $entryPoint ?>?action=admin_suivi_edit&amp;id=<?= (int) $item['idSuivi'] ?>"><?= $e($item['plantationNom']) ?> — <?= $e($item['dateSuivi']) ?> — <?= $e($item['etatNormalise'] ?? $item['etat']) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if ($errors): ?><div class="flash flash-error" role="alert"><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="form-panel followup-form-panel"><h2>Ajouter un suivi</h2>
<form method="post" action="<?= $entryPoint ?>?action=admin_suivis" enctype="multipart/form-data" data-validated-form>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <div class="form-field">
        <label for="adminPlantation">Plantation <span>*</span></label>
        <select id="adminPlantation" name="idPlantation" required data-date-min-target="#adminDateSuivi">
            <option value="">Choisir une plantation</option>
            <?php foreach ($plantations as $p): ?>
                <option value="<?= (int) $p['idPlantation'] ?>" data-date-min="<?= $e(substr((string) $p['dateCreation'], 0, 10)) ?>" <?= (string) ($old['idPlantation'] ?? '') === (string) $p['idPlantation'] ? 'selected' : '' ?>><?= $e($p['nom']) ?> — <?= $e($p['username']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field">
        <label for="adminDateSuivi">Date du suivi <span>*</span></label>
        <input id="adminDateSuivi" name="dateSuivi" type="date" min="<?= $e($selectedPlantationDate) ?>" max="<?= $today ?>" required value="<?= $e($old['dateSuivi'] ?? $today) ?>">
    </div>
    <?php $inputPrefix = 'admin'; require __DIR__ . '/../../FrontOffice/PlantationSuivi/suivi_inputs.php'; ?>
    <button class="button button-primary save-followup-button" type="submit">Enregistrer mon suivi</button>
</form></section>
<section class="table-wrap"><table><thead><tr><th>Date</th><th>Plantation</th><th>Stade</th><?php if ($demoMode): ?><th>Hauteur</th><?php endif; ?><th>Propriétaire</th><th>État observé</th><th>Arrosage</th><th>Observation</th><th>Actions</th></tr></thead><tbody><?php foreach ($suivis as $s): ?><?php $state = (string) ($s['etatNormalise'] ?? $s['etat'] ?? ''); $stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$state] ?? 'status-unknown'; ?><tr><td><?= $e($s['dateSuivi']) ?></td><td><a href="<?= $entryPoint ?>?action=admin_plantation_show&amp;id=<?= (int) $s['idPlantation'] ?>"><?= $e($s['plantationNom']) ?></a></td><td><?= $e($s['stade']) ?></td><?php if ($demoMode): ?><td><?= $s['hauteurCm'] !== null ? $e($s['hauteurCm']) . ' cm' : '—' ?></td><?php endif; ?><td><?= $e($s['username']) ?></td><td><span class="status-badge <?= $stateClass ?>"><?= $e($state) ?></span></td><td><?= $e($s['arrosage']) ?></td><td><?= $e($s['observation']) ?></td><td><a href="<?= $entryPoint ?>?action=admin_suivi_edit&amp;id=<?= (int) $s['idSuivi'] ?>">Modifier</a> · <form class="inline-delete" method="post" action="<?= $entryPoint ?>?action=admin_suivi_delete" data-confirm="Supprimer ce suivi ?"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $s['idSuivi'] ?>"><button class="text-button" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?><?php if (!$suivis): ?><tr><td colspan="<?= $demoMode ? 9 : 8 ?>">Aucun suivi.</td></tr><?php endif; ?></tbody></table></section>
