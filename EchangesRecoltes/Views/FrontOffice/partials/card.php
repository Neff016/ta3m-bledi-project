<?php /** @var Models\Annonce $a */ ?>
<article class="card">
    <a class="card-img" href="<?= e(url('annonce', ['id' => $a->getIdAnnonce()])) ?>">
        <?php if ($a->getPhoto() !== ''): ?>
            <img src="<?= e(photo_url($a->getPhoto())) ?>" alt="<?= e($a->getTitre()) ?>">
        <?php else: ?>
            <span class="placeholder"><?= category_icon($a->getCategorie()) ?></span>
        <?php endif; ?>
    </a>
    <div class="card-body">
        <div class="card-top"><span class="tag"><?= e(t_value('category', $a->getCategorie())) ?></span> <?= status_badge($a->getStatut()) ?></div>
        <h3><a href="<?= e(url('annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></h3>
        <p class="muted"><?= e(qty($a->getQuantite())) ?> <?= e(t_value('unit', $a->getUnite())) ?> · <a class="map-link" href="<?= e(maps_url($a->getLocalisation())) ?>" target="_blank" rel="noopener noreferrer" title="<?= e(t('map.see_on_google')) ?>">📍 <?= e($a->getLocalisation()) ?></a></p>
        <p class="exchange">🔄 <?= e(t('listing.in_exchange', ['what' => $a->getEchangeSouhaite()])) ?></p>
    </div>
</article>
