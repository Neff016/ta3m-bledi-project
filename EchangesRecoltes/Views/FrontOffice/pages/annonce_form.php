<?php
/** @var string $mode  @var ?Models\Annonce $annonce  @var array $values  @var array $errors */
$v = fn(string $k, string $d = '') => $values[$k] ?? $d;
$action = $mode === 'edit' ? url('annonce-edit', ['id' => $annonce->getIdAnnonce()]) : url('annonce-create');
$err = fn(string $k) => isset($errors[$k]) ? '<small class="error">' . e($errors[$k]) . '</small>' : '';
?>
<a class="back" href="<?= e(url($mode === 'edit' ? 'mes-annonces' : 'annonces')) ?>"><?= e(t('common.back')) ?></a>
<h1><?= e(t($mode === 'edit' ? 'listing.edit_title' : 'listing.publish')) ?></h1>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form panel" id="annonce-form" novalidate>
    <?= csrf_field() ?>
    <label><?= e(t('field.title')) ?>
        <input type="text" name="titre" required minlength="3" maxlength="100" data-label="<?= e(t('label.title')) ?>" value="<?= e($v('titre')) ?>"><?= $err('titre') ?>
    </label>
    <div class="row">
        <label><?= e(t('field.category')) ?>
            <select name="categorie" required data-label="<?= e(t('label.category')) ?>">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c) ?>" <?= $v('categorie') === $c ? 'selected' : '' ?>><?= e(ucfirst(t_value('category', $c))) ?></option>
                <?php endforeach; ?>
            </select><?= $err('categorie') ?>
        </label>
        <label><?= e(t('field.product')) ?>
            <input type="text" name="produit" required minlength="2" maxlength="60" data-label="<?= e(t('label.product')) ?>" value="<?= e($v('produit')) ?>"><?= $err('produit') ?>
        </label>
    </div>
    <label><?= e(t('field.description')) ?>
        <textarea name="description" rows="5" required minlength="10" maxlength="1000" data-label="<?= e(t('label.description')) ?>"><?= e($v('description')) ?></textarea><?= $err('description') ?>
    </label>
    <div class="row">
        <label><?= e(t('field.quantity')) ?>
            <input type="number" name="quantite" step="0.01" min="0.01" max="100000" required data-label="<?= e(t('label.quantity')) ?>" value="<?= e($v('quantite')) ?>"><?= $err('quantite') ?>
        </label>
        <label><?= e(t('field.unit')) ?>
            <select name="unite" required data-label="<?= e(t('label.unit')) ?>">
                <?php foreach ($units as $u): ?>
                    <option value="<?= e($u) ?>" <?= $v('unite', 'kg') === $u ? 'selected' : '' ?>><?= e(t_value('unit', $u)) ?></option>
                <?php endforeach; ?>
            </select><?= $err('unite') ?>
        </label>
    </div>
    <label><?= e(t('field.wanted')) ?>
        <input type="text" name="echangeSouhaite" required minlength="3" maxlength="150" data-label="<?= e(t('label.wanted')) ?>" value="<?= e($v('echangeSouhaite')) ?>"><?= $err('echangeSouhaite') ?>
    </label>
    <label><?= e(t('field.location')) ?>
        <input type="text" name="localisation" required minlength="2" maxlength="80" data-label="<?= e(t('label.location')) ?>" value="<?= e($v('localisation')) ?>"><?= $err('localisation') ?>
    </label>
    <label><?= e(t('field.photo')) ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><?= $err('photo') ?>
    </label>
    <button class="btn" type="submit"><?= e(t($mode === 'edit' ? 'common.save' : 'nav.publish')) ?></button>
</form>
