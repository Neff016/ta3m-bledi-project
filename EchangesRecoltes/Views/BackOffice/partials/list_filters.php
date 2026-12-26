<?php
/**
 * Fin d'un formulaire de filtres : lignes par page, tri gardé et boutons.
 * @var array $sort  @var array<string, string> $query  @var int $perPage  @var int[] $perPages
 */
?>
<label class="field"><span><?= e(t('admin.per_page')) ?></span>
    <select name="parPage" data-autosubmit>
        <?php foreach ($perPages as $n): ?>
            <option value="<?= $n ?>" <?= $n === $perPage ? 'selected' : '' ?>><?= $n ?></option>
        <?php endforeach; ?>
    </select>
</label>
<?php if (isset($query['tri'])): ?>
    <input type="hidden" name="tri" value="<?= e($query['tri']) ?>"><input type="hidden" name="sens" value="<?= e($query['sens']) ?>">
<?php endif; ?>
<button class="btn" type="submit"><?= e(t('common.filter')) ?></button>
<a class="btn btn-light" href="<?= e(url($sort['page'])) ?>"><?= e(t('common.reset')) ?></a>
