<?php
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$adminMode = $adminMode ?? false;
$demoMode = $demoMode ?? false;
$entryPoint = $entryPoint ?? 'index.php';
$formAction = $adminMode
    ? $entryPoint . '?action=admin_suivi_update&amp;id=' . (int) $recordId
    : $entryPoint . '?action=' . ($editing ? 'suivi_update&amp;id=' . (int) $recordId : 'suivi_create&amp;plantation=' . (int) $plantation['idPlantation']);
$cancelUrl = $adminMode ? $entryPoint . '?action=admin_suivis' : $entryPoint . '?action=plantation_show&amp;id=' . (int) $plantation['idPlantation'];
?>
<section class="page-hero page-hero-compact"><div><p class="eyebrow">Suivi · <?= $e($plantation['nom']) ?></p><h1><?= $editing ? 'Modifier le suivi' : 'Ajouter un suivi' ?></h1></div></section>
<section class="form-panel followup-form-panel">
    <?php if ($errors): ?><div class="flash flash-error" role="alert"><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= $formAction ?>" enctype="multipart/form-data" data-validated-form>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="idPlantation" value="<?= (int) $plantation['idPlantation'] ?>">
        <div class="form-field"><label for="dateSuivi">Date du suivi <span>*</span></label><input id="dateSuivi" name="dateSuivi" type="date" min="<?= $e(substr((string) $plantation['dateCreation'], 0, 10)) ?>" max="<?= date('Y-m-d') ?>" required value="<?= $e(substr((string) ($old['dateSuivi'] ?? ''), 0, 10)) ?>"></div>
        <?php $inputPrefix = $adminMode ? 'admin' : 'suivi'; require __DIR__ . '/suivi_inputs.php'; ?>
        <div class="form-actions"><button class="button button-primary save-followup-button" type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Enregistrer mon suivi' ?></button><a class="button button-light" href="<?= $cancelUrl ?>">Annuler</a></div>
    </form>
</section>
