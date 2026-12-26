<?php /** @var Models\Utilisateur $membre @var Models\Annonce[] $annonces */ ?>
<section class="panel">
    <h2><?= e(t('admin.member_details')) ?></h2>
    <ul class="facts">
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.email')])) ?></strong> <bdi><?= e($membre->getEmail()) ?></bdi></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.city')])) ?></strong> <?= e($membre->getVille()) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('field.role')])) ?></strong> <?= e(t_value('role', $membre->getRole())) ?></li>
        <li><strong><?= e(t('field.with_colon', ['field' => t('admin.proposals_sent')])) ?></strong> <?= (int) $membre->getExtra('nbPropositions') ?></li>
    </ul>
</section>

<section class="panel">
    <h2><?= e(t('admin.member_listings', ['n' => count($annonces)])) ?></h2>
    <?php if (!$annonces): ?>
        <?= empty_state('listings', t('admin.member_no_listing')) ?>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th><?= e(t('field.listing')) ?></th><th><?= e(t('field.category')) ?></th><th><?= e(t('field.location')) ?></th><th><?= e(t('admin.published')) ?></th><th><?= e(t('field.reports_short')) ?></th><th><?= e(t('field.status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($annonces as $a): ?>
            <tr>
                <td><a href="<?= e(url('admin-annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></td>
                <td data-label="<?= e(t('field.category')) ?>"><?= e(t_value('category', $a->getCategorie())) ?></td>
                <td data-label="<?= e(t('field.location')) ?>"><?= e($a->getLocalisation()) ?></td>
                <td data-label="<?= e(t('admin.published')) ?>" class="nowrap"><?= e(date_fr($a->getDatePublication())) ?></td>
                <td data-label="<?= e(t('field.reports_short')) ?>"><?= $a->getNbSignalements() ?></td>
                <td data-label="<?= e(t('field.status')) ?>"><?= status_badge($a->getStatut()) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>
