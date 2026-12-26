<?php /** Sélecteur de langue, commun au Front Office et au Back Office. @var array $langLinks @var string $lang */ ?>
<details class="lang-switch">
    <summary aria-label="<?= e(t('lang.choose')) ?>" title="<?= e(t('lang.choose')) ?>">
        <img src="<?= e($langLinks[$lang]['flag']) ?>" alt="" width="21" height="14">
        <span><?= e($langLinks[$lang]['label']) ?></span>
    </summary>
    <div class="lang-menu">
        <?php foreach ($langLinks as $code => $l): ?>
            <a href="<?= e($l['url']) ?>" lang="<?= e($code) ?>"<?= $l['active'] ? ' class="active" aria-current="true"' : '' ?>>
                <img src="<?= e($l['flag']) ?>" alt="" width="21" height="14"> <?= e($l['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</details>
