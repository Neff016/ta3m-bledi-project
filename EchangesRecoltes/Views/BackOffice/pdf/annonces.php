<?php
/**
 * Rapport PDF (paysage) des annonces filtrées.
 * @var Models\Annonce[] $annonces  @var array<string, string> $filters
 * @var string $sortLabel  @var string $sortDir  @var string $generatedAt
 */
$labels = ['q' => t('pdf.search'), 'statut' => t('field.status'), 'categorie' => t('field.category'),
           'du' => t('admin.date_from'), 'au' => t('admin.date_to')];
$groupes = ['statut' => 'status', 'categorie' => 'category'];   // valeurs traduites ; la recherche reste telle quelle
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="UTF-8">
<title><?= e(t('pdf.report_title')) ?></title>
<style>
    /* Charte graphique : olive #556b2f, terracotta #c0623b, crème #faf5e8, ligne #e4dcc6 */
    @page { margin: 80px 30px 55px 30px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; color: #2b2b2b; }
    header { position: fixed; top: -62px; left: 0; right: 0; height: 40px;
             background: #556b2f; color: #fff; padding: 8px 14px; border-radius: 8px; }
    header .brand { font-size: 14pt; font-weight: bold; }
    header .module { font-size: 8.5pt; }
    footer { position: fixed; bottom: -38px; left: 0; right: 0; height: 22px;
             border-top: 2px solid #c0623b; padding-top: 5px; font-size: 8pt; color: #6f6a5d; }
    h1 { color: #556b2f; font-size: 15pt; margin: 0 0 6px 0; }
    .summary { background: #faf5e8; border: 1px solid #e4dcc6; border-radius: 6px; padding: 6px 10px; margin-bottom: 10px; }
    .summary strong { color: #c0623b; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; } /* en-tête du tableau répété sur chaque page */
    th { background: #556b2f; color: #fff; text-align: left; padding: 5px 4px; font-size: 8pt; }
    td { padding: 4px; border-bottom: 1px solid #e4dcc6; vertical-align: top; }
    tr:nth-child(even) td { background: #faf5e8; }
    tr { page-break-inside: avoid; }
    .num { text-align: right; white-space: nowrap; }
    .empty { text-align: center; color: #6f6a5d; padding: 20px; }
</style>
</head>
<body>
<header>
    <div class="brand"><?= e(t('site.name')) ?></div>
    <div class="module"><?= e(t('pdf.back_office', ['module' => t('site.module')])) ?></div>
</header>

<footer><?= e(t('pdf.generated', ['site' => t('site.name'), 'date' => $generatedAt])) ?></footer>

<main>
    <h1><?= e(t('pdf.report_title')) ?></h1>
    <div class="summary">
        <strong><?= e(t('pdf.total', ['count' => tn('count.listings', count($annonces))])) ?></strong>
        &nbsp;·&nbsp; <?= e(t('pdf.generated_short', ['date' => $generatedAt])) ?>
        &nbsp;·&nbsp; <?= e(t('pdf.filters')) ?>
        <?php if (!$filters): ?>
            <?= e(t('pdf.no_filter')) ?>
        <?php else: ?>
            <?php $parts = []; foreach ($filters as $key => $value) {
                $texte = match (true) {
                    isset($groupes[$key])              => t_value($groupes[$key], $value),
                    in_array($key, ['du', 'au'], true) => date_fr($value),
                    default                            => $value,
                };
                $parts[] = t('pdf.filter', ['name' => $labels[$key] ?? $key, 'value' => $texte]);
            } ?>
            <?= e(implode(', ', $parts)) ?>
        <?php endif; ?>
        &nbsp;·&nbsp; <?= e(t('admin.sorted_by', ['column' => $sortLabel, 'direction' => $sortDir])) ?>
    </div>

    <table>
        <thead>
        <tr>
            <th><?= e(t('field.id')) ?></th><th><?= e(t('field.title')) ?></th><th><?= e(t('field.category')) ?></th>
            <th><?= e(t('field.product')) ?></th><th class="num"><?= e(t('field.quantity')) ?></th>
            <th><?= e(t('field.wanted')) ?></th><th><?= e(t('field.location')) ?></th><th><?= e(t('field.status')) ?></th>
            <th class="num"><?= e(t('field.reports_short')) ?></th><th><?= e(t('field.author')) ?></th><th><?= e(t('common.date')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$annonces): ?>
            <tr><td colspan="11" class="empty"><?= e(t('pdf.none_found')) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($annonces as $a): ?>
            <tr>
                <td><?= (int) $a->getIdAnnonce() ?></td>
                <td><?= e($a->getTitre()) ?></td>
                <td><?= e(t_value('category', $a->getCategorie())) ?></td>
                <td><?= e($a->getProduit()) ?></td>
                <td class="num"><?= e(qty($a->getQuantite())) ?> <?= e(t_value('unit', $a->getUnite())) ?></td>
                <td><?= e($a->getEchangeSouhaite()) ?></td>
                <td><?= e($a->getLocalisation()) ?></td>
                <td><?= e(t_value('status', $a->getStatut())) ?></td>
                <td class="num"><?= (int) $a->getNbSignalements() ?></td>
                <td><?= e($a->getExtra('auteurNom')) ?></td>
                <td><?= e(date_fr($a->getDatePublication())) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
