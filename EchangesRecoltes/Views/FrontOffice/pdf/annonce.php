<?php
/** Fiche PDF d'une annonce. @var Models\Annonce $annonce  @var ?string $photoPath  @var string $generatedAt */
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="UTF-8">
<title><?= e($annonce->getTitre()) ?></title>
<style>
    /* Charte graphique : olive #556b2f, terracotta #c0623b, crème #faf5e8, ligne #e4dcc6 */
    @page { margin: 90px 40px 70px 40px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; color: #2b2b2b; }
    header { position: fixed; top: -70px; left: 0; right: 0; height: 50px;
             background: #556b2f; color: #fff; padding: 10px 16px; border-radius: 8px; }
    header .brand { font-size: 15pt; font-weight: bold; }
    header .module { font-size: 9pt; }
    footer { position: fixed; bottom: -50px; left: 0; right: 0; height: 30px;
             border-top: 2px solid #c0623b; padding-top: 6px; font-size: 8.5pt; color: #6f6a5d; text-align: center; }
    h1 { color: #556b2f; font-size: 18pt; margin: 0 0 8px 0; }
    h2 { color: #c0623b; font-size: 12pt; margin: 18px 0 6px 0; }
    .tag { display: inline-block; background: #faf5e8; border: 1px solid #e4dcc6; border-radius: 10px;
           padding: 2px 10px; font-size: 9pt; }
    .statut { display: inline-block; background: #c0623b; color: #fff; border-radius: 10px;
              padding: 2px 10px; font-size: 9pt; }
    .meta { color: #6f6a5d; font-size: 9.5pt; margin: 8px 0 14px 0; }
    table.facts { width: 100%; border-collapse: collapse; }
    table.facts th { width: 32%; text-align: left; background: #faf5e8; color: #556b2f;
                     padding: 6px 8px; border: 1px solid #e4dcc6; }
    table.facts td { padding: 6px 8px; border: 1px solid #e4dcc6; }
    .photo { margin: 6px 0 4px 0; text-align: center; }
    .photo img { max-width: 100%; max-height: 260px; border: 1px solid #e4dcc6; border-radius: 8px; }
    .description { background: #faf5e8; border-left: 4px solid #556b2f; padding: 8px 12px; line-height: 1.45; }
</style>
</head>
<body>
<header>
    <div class="brand"><?= e(t('site.name')) ?></div>
    <div class="module"><?= e(t('pdf.sheet', ['module' => t('site.module'), 'id' => (int) $annonce->getIdAnnonce()])) ?></div>
</header>

<footer><?= e(t('pdf.generated', ['site' => t('site.name'), 'date' => $generatedAt])) ?></footer>

<main>
    <h1><?= e($annonce->getTitre()) ?></h1>
    <span class="tag"><?= e(t_value('category', $annonce->getCategorie())) ?></span>
    <span class="statut"><?= e(t_value('status', $annonce->getStatut())) ?></span>
    <p class="meta"><?= t_html('listing.published_by', [
        'date'   => e(date_fr($annonce->getDatePublication())),
        'author' => '<strong>' . e($annonce->getExtra('auteurNom')) . '</strong>',
    ]) ?></p>

    <?php if ($photoPath !== null): ?>
        <div class="photo"><img src="<?= e($photoPath) ?>" alt="<?= e($annonce->getTitre()) ?>"></div>
    <?php endif; ?>

    <h2><?= e(t('pdf.info')) ?></h2>
    <table class="facts">
        <tr><th><?= e(t('field.product')) ?></th><td><?= e($annonce->getProduit()) ?></td></tr>
        <tr><th><?= e(t('field.quantity')) ?></th><td><?= e(qty($annonce->getQuantite())) ?> <?= e(t_value('unit', $annonce->getUnite())) ?></td></tr>
        <tr><th><?= e(t('field.wanted')) ?></th><td><?= e($annonce->getEchangeSouhaite()) ?></td></tr>
        <tr><th><?= e(t('field.location')) ?></th><td><?= e($annonce->getLocalisation()) ?></td></tr>
        <tr><th><?= e(t('field.author')) ?></th><td><?= e($annonce->getExtra('auteurNom')) ?></td></tr>
        <tr><th><?= e(t('field.published_on')) ?></th><td><?= e(date_fr($annonce->getDatePublication())) ?></td></tr>
    </table>

    <h2><?= e(t('field.description')) ?></h2>
    <div class="description"><?= nl2br(e($annonce->getDescription())) ?></div>
</main>
</body>
</html>
