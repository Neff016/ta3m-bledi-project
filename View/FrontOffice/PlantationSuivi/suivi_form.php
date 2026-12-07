<?php
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$adminMode = $adminMode ?? false;
$entryPoint = $entryPoint ?? 'index.php';
$formAction = $adminMode
    ? $entryPoint . '?action=admin_suivi_update&amp;id=' . (int) $recordId
    : $entryPoint . '?action=' . ($editing ? 'suivi_update&amp;id=' . (int) $recordId : 'suivi_create&amp;plantation=' . (int) $plantation['idPlantation']);
$cancelUrl = $adminMode ? $entryPoint . '?action=admin_suivis' : $entryPoint . '?action=plantation_show&amp;id=' . (int) $plantation['idPlantation'];
$etatOptions = ['Bon', 'Moyen', 'À surveiller'];
$currentEtat = (string) ($old['etat'] ?? '');
if ($currentEtat !== '' && !in_array($currentEtat, $etatOptions, true)) {
    $etatOptions[] = $currentEtat;
}
?>
<section class="page-hero page-hero-compact"><div><p class="eyebrow">Suivi · <?= $e($plantation['nom']) ?></p><h1><?= $editing ? 'Modifier le suivi' : 'Ajouter une observation' ?></h1></div></section>
<section class="form-panel">
    <?php if ($errors): ?><div class="flash flash-error" role="alert"><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= $formAction ?>" data-validated-form>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="idPlantation" value="<?= (int) $plantation['idPlantation'] ?>">
        <div class="form-field"><label for="dateSuivi">Date du suivi <span>*</span></label><input id="dateSuivi" name="dateSuivi" type="date" min="<?= $e(substr((string) $plantation['dateCreation'], 0, 10)) ?>" max="<?= date('Y-m-d') ?>" required value="<?= $e(substr((string) ($old['dateSuivi'] ?? ''), 0, 10)) ?>"></div>
        <div class="form-field"><label for="etat">État de la plantation <span>*</span></label><select id="etat" name="etat" required><option value="">Choisir un état</option><?php foreach ($etatOptions as $etat): ?><option value="<?= $e($etat) ?>" <?= $currentEtat === $etat ? 'selected' : '' ?>><?= $e($etat) ?></option><?php endforeach; ?></select></div>
        <div class="form-field"><label for="arrosage">Arrosage</label><input id="arrosage" name="arrosage" maxlength="100" value="<?= $e($old['arrosage'] ?? '') ?>"></div>
        <div class="form-field"><label for="observation">Observation</label><textarea id="observation" name="observation" maxlength="2000" rows="4"><?= $e($old['observation'] ?? '') ?></textarea></div>
        <div class="form-field"><label for="photo">Photo (facultative, chemin ou URL)</label><input id="photo" name="photo" maxlength="500" value="<?= $e($old['photo'] ?? '') ?>"><small>La sélection et l’envoi de fichier ne sont pas encore activés.</small></div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editing ? 'Enregistrer' : 'Ajouter le suivi' ?></button><a class="button button-light" href="<?= $cancelUrl ?>">Annuler</a></div>
    </form>
</section>
