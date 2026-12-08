<?php
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$inputPrefix = $inputPrefix ?? 'suivi';
$photoBasePath = $photoBasePath ?? '../../';
$photoSubject = isset($plantation['nom']) ? $plantation['nom'] : 'la plantation';
$stateCards = [
    ['value' => 'Bon', 'icon' => '🌱', 'description' => 'La plante semble en bonne santé.', 'class' => 'good'],
    ['value' => 'Moyen', 'icon' => '🌿', 'description' => 'Un suivi régulier est conseillé.', 'class' => 'medium'],
    ['value' => 'À surveiller', 'icon' => '🍂', 'description' => 'Un contrôle de la plante est recommandé.', 'class' => 'watch'],
];
$stageCards = [
    ['value' => 'Semis / Germination', 'legacyValues' => ['Semis', 'Germination'], 'icon' => '🌰'],
    ['value' => 'Croissance', 'icon' => '🌿'],
    ['value' => 'Floraison', 'icon' => '🌼'],
    ['value' => 'Fructification', 'icon' => '🍅'],
    ['value' => 'Récolte', 'icon' => '🌾'],
];
$currentState = (string) ($old['etat'] ?? '');
$currentStage = (string) ($old['stade'] ?? '');
if ($currentState !== '' && !in_array($currentState, array_column($stateCards, 'value'), true)) {
    $stateCards[] = ['value' => $currentState, 'icon' => '🌿', 'description' => 'Valeur déjà enregistrée, conservée pour cette modification.', 'class' => 'legacy'];
}
if ($currentStage === 'Maturité') {
    $stageCards[] = ['value' => 'Maturité', 'icon' => '🌿'];
}
$photoIsSafe = static function ($value): bool {
    $photo = trim((string) ($value ?? ''));
    if ($photo === '' || str_contains($photo, '..')) {
        return false;
    }
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return true;
    }
    return preg_match('#^/?[A-Za-z0-9_-]+(?:/[A-Za-z0-9_.-]+)*\.(?:jpe?g|png|webp)$#i', $photo) === 1;
};
$photoUrl = static function ($value) use ($photoBasePath): string {
    $photo = trim((string) ($value ?? ''));
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return $photo;
    }
    return rtrim($photoBasePath, '/') . '/' . ltrim($photo, '/');
};
$waterChoice = (string) ($old['arrosageChoix'] ?? '');
$waterAmount = (string) ($old['quantiteEau'] ?? '');
$showOldWatering = trim((string) ($old['arrosage'] ?? '')) !== '' && $waterChoice === '';
$wateringRequired = empty($editing) && !$showOldWatering ? 'required' : '';
?>
<fieldset class="choice-fieldset">
    <legend>État de la plante <span>*</span></legend>
    <p class="form-help">Choisissez l’état qui correspond le mieux à votre observation.</p>
    <div class="choice-card-grid state-card-grid" role="radiogroup" aria-label="État de la plante">
        <?php foreach ($stateCards as $index => $card): ?>
            <?php $checked = $currentState === $card['value']; ?>
            <label class="choice-card state-card state-card-<?= $e($card['class']) ?>">
                <input type="radio" name="etat" value="<?= $e($card['value']) ?>" id="<?= $e($inputPrefix . 'Etat' . $index) ?>" required <?= $checked ? 'checked' : '' ?>>
                <span class="choice-card-content">
                    <span class="choice-illustration" aria-hidden="true"><?= $e($card['icon']) ?></span>
                    <span class="choice-card-title"><?= $e($card['value']) ?></span>
                    <span class="choice-card-description"><?= $e($card['description']) ?></span>
                    <span class="choice-check" aria-hidden="true">✓</span>
                </span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="choice-fieldset">
    <legend>Stade de développement <span>*</span></legend>
    <p class="form-help">Choisissez le stade qui convient à votre culture.</p>
    <div class="choice-card-grid stage-card-grid" role="radiogroup" aria-label="Stade de développement">
        <?php foreach ($stageCards as $index => $stage): ?>
            <?php $stageSelected = $currentStage === $stage['value'] || in_array($currentStage, $stage['legacyValues'] ?? [], true); ?>
            <label class="choice-card stage-card">
                <input type="radio" name="stade" value="<?= $e($stage['value']) ?>" id="<?= $e($inputPrefix . 'Stage' . $index) ?>" required <?= $stageSelected ? 'checked' : '' ?>>
                <span class="choice-card-content">
                    <span class="choice-illustration" aria-hidden="true"><?= $e($stage['icon']) ?></span>
                    <span class="choice-card-title"><?= $e($stage['value']) ?></span>
                    <span class="choice-check" aria-hidden="true">✓</span>
                </span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="choice-fieldset watering-fieldset" data-watering-group>
    <legend>💧 Avez-vous arrosé votre plantation aujourd'hui ?</legend>
    <?php if ($showOldWatering): ?><p class="form-help">Arrosage précédemment enregistré : <?= $e($old['arrosage']) ?>. Vous pouvez le conserver ou choisir une réponse.</p><?php endif; ?>
    <div class="choice-card-grid watering-card-grid" role="radiogroup" aria-label="Arrosage aujourd'hui">
        <label class="choice-card watering-card">
            <input type="radio" name="arrosageChoix" value="oui" id="<?= $e($inputPrefix . 'ArrosageOui') ?>" data-water-option <?= $waterChoice === 'oui' ? 'checked' : '' ?> <?= $wateringRequired ?>>
            <span class="choice-card-content"><span class="choice-illustration" aria-hidden="true">💧</span><span class="choice-card-title">Oui</span><span class="choice-check" aria-hidden="true">✓</span></span>
        </label>
        <label class="choice-card watering-card">
            <input type="radio" name="arrosageChoix" value="non" id="<?= $e($inputPrefix . 'ArrosageNon') ?>" data-water-option <?= $waterChoice === 'non' ? 'checked' : '' ?> <?= $wateringRequired ?>>
            <span class="choice-card-content"><span class="choice-illustration" aria-hidden="true">🌤️</span><span class="choice-card-title">Non</span><span class="choice-check" aria-hidden="true">✓</span></span>
        </label>
    </div>
    <div class="form-field water-quantity-field" data-water-quantity <?= $waterChoice === 'oui' ? '' : 'hidden' ?>>
        <label for="<?= $e($inputPrefix . 'QuantiteEau') ?>">Quantité d'eau (litres), si vous la connaissez</label>
        <input id="<?= $e($inputPrefix . 'QuantiteEau') ?>" name="quantiteEau" type="number" min="0.01" max="9999.99" step="0.01" placeholder="Ex. 2 litres" value="<?= $e($waterAmount) ?>" data-water-amount <?= $waterChoice === 'oui' ? '' : 'disabled' ?>>
    </div>
</fieldset>

<div class="form-field">
    <label for="<?= $e($inputPrefix . 'HauteurCm') ?>">📏 Hauteur mesurée (cm)</label>
    <input id="<?= $e($inputPrefix . 'HauteurCm') ?>" name="hauteurCm" type="number" min="0.01" max="9999.99" step="0.01" placeholder="Ex. 35 cm" value="<?= $e($old['hauteurCm'] ?? '') ?>">
    <small>Facultatif. Inscrivez uniquement une mesure réellement prise.</small>
</div>

<div class="form-field">
    <label for="<?= $e($inputPrefix . 'Photo') ?>">📷 Ajouter une photo de ma plante</label>
    <?php if ($photoIsSafe($old['photo'] ?? '')): ?>
        <div class="existing-photo-preview">
            <a href="<?= $e($photoUrl($old['photo'])) ?>" target="_blank" rel="noopener noreferrer">
                <img src="<?= $e($photoUrl($old['photo'])) ?>" alt="Photo actuelle de <?= $e($photoSubject) ?>">
                <span>Photo actuelle · ouvrir l'image</span>
            </a>
        </div>
    <?php elseif (!empty($old['photo'])): ?>
        <p class="form-help">Une photo est déjà enregistrée. Elle sera conservée si vous ne choisissez pas une nouvelle image.</p>
    <?php endif; ?>
    <input id="<?= $e($inputPrefix . 'Photo') ?>" name="photoFichier" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-photo-input>
    <small>JPG, PNG ou WebP · 5 Mo maximum. La photo existante est conservée si vous ne la remplacez pas.</small>
    <div class="photo-preview" data-photo-preview hidden>
        <img src="" alt="Aperçu de la photo sélectionnée">
        <span data-photo-name></span>
    </div>
    <p class="photo-upload-error" data-photo-error role="status" hidden></p>
</div>

<div class="form-field">
    <label for="<?= $e($inputPrefix . 'Observation') ?>">📝 Avez-vous remarqué quelque chose ?</label>
    <textarea id="<?= $e($inputPrefix . 'Observation') ?>" name="observation" maxlength="2000" rows="4" placeholder="Exemple : Les feuilles sont plus vertes, la plante a grandi, quelques feuilles sont jaunes…"><?= $e($old['observation'] ?? '') ?></textarea>
</div>
