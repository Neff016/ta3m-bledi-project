<?php /** @var Models\Annonce $annonce */ ?>
<section class="panel">
    <h2 class="panel-title"><?= e(t('admin.details')) ?> <?= status_badge($annonce->getStatut()) ?></h2>
    <?php if ($annonce->getPhoto() !== ''): ?><img class="thumb" src="<?= e(photo_url($annonce->getPhoto())) ?>" alt=""><?php endif; ?>
    <p class="description"><?= nl2br(e($annonce->getDescription())) ?></p>
    <ul class="facts">
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.author')])) ?></strong> <a href="<?= e(url('admin-membre', ['id' => $annonce->getIdUtilisateur()])) ?>"><?= e($annonce->getExtra('auteurNom')) ?></a> (<?= e($annonce->getExtra('auteurVille')) ?>)</li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('admin.category_product')])) ?></strong> <?= e(t_value('category', $annonce->getCategorie())) ?> / <?= e($annonce->getProduit()) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.quantity')])) ?></strong> <?= e(qty($annonce->getQuantite())) ?> <?= e(t_value('unit', $annonce->getUnite())) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.wanted')])) ?></strong> <?= e($annonce->getEchangeSouhaite()) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.location')])) ?></strong> <a class="map-link" href="<?= e(maps_url($annonce->getLocalisation())) ?>" target="_blank" rel="noopener noreferrer" title="<?= e(t('map.see_on_google')) ?>">📍 <?= e($annonce->getLocalisation()) ?></a></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('admin.published')])) ?></strong> <?= e(date_fr($annonce->getDatePublication())) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.reports')])) ?></strong> <?= $annonce->getNbSignalements() ?></li>
    </ul>
    <div class="actions">
        <form class="inline" method="post" action="<?= e(url('admin-annonce-status')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $annonce->getIdAnnonce() ?>"><input type="hidden" name="from" value="detail">
            <select name="statut" aria-label="<?= e(t('field.status')) ?>">
                <?php foreach (Models\Annonce::STATUTS as $s): ?>
                    <option value="<?= e($s) ?>" <?= $annonce->getStatut() === $s ? 'selected' : '' ?>><?= e(t_value('status', $s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit"><?= e(t('admin.change_status')) ?></button>
        </form>
        <form method="post" action="<?= e(url('admin-annonce-delete')) ?>" data-confirm="<?= e(t('admin.confirm_delete')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $annonce->getIdAnnonce() ?>">
            <button class="btn btn-danger" type="submit"><?= icon('trash') ?> <?= e(t('common.delete')) ?></button>
        </form>
        <a class="btn btn-light" href="<?= e(url('annonce-pdf', ['id' => $annonce->getIdAnnonce()])) ?>"><?= icon('pdf') ?> <?= e(t('admin.sheet_pdf')) ?></a>
    </div>
</section>

<section class="panel">
    <h2><?= e(t('field.location')) ?></h2>
    <iframe class="map-frame" src="<?= e(maps_embed_url($annonce->getLocalisation())) ?>"
            title="<?= e(t('js.map_title', ['place' => $annonce->getLocalisation()])) ?>"
            loading="lazy" referrerpolicy="no-referrer"></iframe>
</section>

<section class="panel">
    <h2><?= e(t('admin.proposals', ['n' => count($propositions)])) ?></h2>
    <?php if (!$propositions): ?>
        <?= empty_state('exchange', t('admin.no_proposals')) ?>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th><?= e(t('field.member')) ?></th><th><?= e(t('field.offer')) ?></th><th><?= e(t('field.message')) ?></th><th><?= e(t('common.date')) ?></th><th><?= e(t('field.status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($propositions as $p): ?>
            <tr>
                <td data-label="<?= e(t('field.member')) ?>"><?= e($p->getExtra('auteurNom')) ?></td>
                <td data-label="<?= e(t('field.offer')) ?>"><bdi><?= e($p->getOffre()) ?></bdi></td>
                <td data-label="<?= e(t('field.message')) ?>"><bdi><?= e($p->getMessage()) ?></bdi></td>
                <td data-label="<?= e(t('common.date')) ?>"><?= e(date_fr($p->getDateProposition())) ?></td>
                <td data-label="<?= e(t('field.status')) ?>"><?= status_badge($p->getStatut()) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>
