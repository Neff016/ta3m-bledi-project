<?php
/** @var Models\Annonce $annonce */
$id = $annonce->getIdAnnonce();
$label = fn(string $key) => t('field.with_colon', ['field' => t($key)]); // « Produit : »
?>
<a class="back" href="<?= e(url('annonces')) ?>"><?= e(t('common.back_listings')) ?></a>

<article class="detail">
    <div class="detail-img">
        <?php if ($annonce->getPhoto() !== ''): ?>
            <img src="<?= e(photo_url($annonce->getPhoto())) ?>" alt="<?= e($annonce->getTitre()) ?>">
        <?php else: ?>
            <span class="placeholder big"><?= category_icon($annonce->getCategorie()) ?></span>
        <?php endif; ?>
    </div>
    <div class="detail-info">
        <div><span class="tag"><?= e(t_value('category', $annonce->getCategorie())) ?></span> <?= status_badge($annonce->getStatut()) ?></div>
        <h1><?= e($annonce->getTitre()) ?></h1>
        <p class="muted"><?= t_html('listing.published_by', [
            'date'   => e(date_fr($annonce->getDatePublication())),
            'author' => '<strong>' . e($annonce->getExtra('auteurNom')) . '</strong>',
        ]) ?></p>
        <p class="description"><?= nl2br(e($annonce->getDescription())) ?></p>
        <ul class="facts">
            <li><strong><?= e($label('field.product')) ?></strong> <?= e($annonce->getProduit()) ?></li>
            <li><strong><?= e($label('field.quantity')) ?></strong> <?= e(qty($annonce->getQuantite())) ?> <?= e(t_value('unit', $annonce->getUnite())) ?></li>
            <li><strong><?= e($label('field.wanted')) ?></strong> <?= e($annonce->getEchangeSouhaite()) ?></li>
            <li><strong><?= e($label('field.location')) ?></strong> <a class="map-link" href="<?= e(maps_url($annonce->getLocalisation())) ?>" target="_blank" rel="noopener noreferrer" title="<?= e(t('map.see_on_google')) ?>">📍 <?= e($annonce->getLocalisation()) ?></a></li>
        </ul>

        <div class="actions">
            <?php if ($user && !$isOwner && $annonce->isActive()): ?>
                <form method="post" action="<?= e(url('conversation-contact')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="idAnnonce" value="<?= $id ?>">
                    <button class="btn" type="submit">💬 <?= e(t('listing.contact')) ?></button>
                </form>
            <?php endif; ?>
            <a class="btn btn-light" href="<?= e(url('annonce-pdf', ['id' => $id])) ?>"><?= e(t('common.download_pdf')) ?></a>
            <?php if ($isOwner): ?>
                <?php if ($annonce->isActive()): ?>
                    <a class="btn" href="<?= e(url('annonce-edit', ['id' => $id])) ?>"><?= e(t('common.edit')) ?></a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('annonce-delete')) ?>" data-confirm="<?= e(t('listing.confirm_delete')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-danger" type="submit"><?= e(t('common.delete')) ?></button>
                </form>
            <?php elseif ($user && !$hasReported): ?>
                <form method="post" action="<?= e(url('annonce-report')) ?>" data-confirm="<?= e(t('listing.confirm_report')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-light" type="submit">⚑ <?= e(t('listing.report')) ?></button>
                </form>
            <?php elseif ($user && $hasReported): ?>
                <span class="muted"><?= e(t('listing.you_reported')) ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>

<section class="panel">
    <h2><?= e(t('field.location')) ?></h2>
    <iframe class="map-frame" src="<?= e(maps_embed_url($annonce->getLocalisation())) ?>"
            title="<?= e(t('js.map_title', ['place' => $annonce->getLocalisation()])) ?>"
            loading="lazy" referrerpolicy="no-referrer"></iframe>
</section>

<?php if (!$isOwner && $annonce->isActive()): ?>
    <section class="panel">
        <h2><?= e(t('exchange.make')) ?></h2>
        <?php if (!$user): ?>
            <p><?= t_html('exchange.login', [
                'link' => '<a href="' . e(config('dev_login') ? url('dev-login') : \Controllers\Auth::loginUrl()) . '">' . e(t('exchange.login_link')) . '</a>',
            ]) ?></p>
        <?php elseif ($hasPending): ?>
            <p class="muted"><?= e(t('exchange.already_pending')) ?></p>
        <?php else: ?>
            <form method="post" action="<?= e(url('proposition-create')) ?>" class="form" id="proposition-form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="idAnnonce" value="<?= $id ?>">
                <label><?= e(t('exchange.your_offer')) ?>
                    <input type="text" name="offre" required minlength="3" maxlength="150" data-label="<?= e(t('label.offer')) ?>" placeholder="<?= e(t('exchange.offer_example')) ?>">
                </label>
                <label><?= e(t('exchange.message_optional')) ?>
                    <textarea name="message" rows="3" maxlength="500" data-label="<?= e(t('label.message')) ?>"></textarea>
                </label>
                <button class="btn" type="submit"><?= e(t('exchange.send')) ?></button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($propositions): ?>
    <section class="panel">
        <h2><?= e(t($isOwner ? 'exchange.received' : 'exchange.yours')) ?></h2>
        <?php foreach ($propositions as $p): ?>
            <div class="proposal">
                <div>
                    <strong><?= e($p->getExtra('auteurNom')) ?></strong> (<?= e($p->getExtra('auteurVille')) ?>)
                    <?= status_badge($p->getStatut()) ?>
                    <p>🔄 <?= e($p->getOffre()) ?></p>
                    <?php if ($p->getMessage() !== ''): ?><p class="muted"><?= e(t('exchange.quote', ['text' => $p->getMessage()])) ?></p><?php endif; ?>
                    <small class="muted"><?= e(date_fr($p->getDateProposition())) ?></small>
                </div>
                <?php if ($isOwner && $p->isPending()): ?>
                    <div class="actions">
                        <form method="post" action="<?= e(url('proposition-answer')) ?>" data-confirm="<?= e(t('exchange.confirm_accept')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getIdProposition() ?>">
                            <input type="hidden" name="action" value="accept">
                            <button class="btn btn-sm" type="submit"><?= e(t('exchange.accept')) ?></button>
                        </form>
                        <form method="post" action="<?= e(url('proposition-answer')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getIdProposition() ?>">
                            <input type="hidden" name="action" value="refuse">
                            <button class="btn btn-light btn-sm" type="submit"><?= e(t('exchange.refuse')) ?></button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
