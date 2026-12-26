<?php /** @var array $result */ ?>
<section class="hero">
    <h1><?= e(t('site.module')) ?></h1>
    <p><?= e(t('listing.hero_text')) ?></p>
    <a class="btn" href="<?= e(url('annonce-create')) ?>">+ <?= e(t('listing.publish')) ?></a>
</section>

<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="annonces">
    <input type="search" name="q" placeholder="<?= e(t('listing.search')) ?>" value="<?= e($filters['q']) ?>">
    <select name="categorie">
        <option value=""><?= e(t('listing.all_categories')) ?></option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= e($c) ?>" <?= $filters['categorie'] === $c ? 'selected' : '' ?>><?= e(ucfirst(t_value('category', $c))) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="localisation" placeholder="<?= e(t('listing.city')) ?>" value="<?= e($filters['localisation']) ?>">
    <button class="btn" type="submit"><?= e(t('common.filter')) ?></button>
    <a class="btn btn-light" href="<?= e(url('annonces')) ?>"><?= e(t('common.reset')) ?></a>
</form>

<?php if ($suggestions): ?>
    <section class="suggestions">
        <h2>✨ <?= e(t('listing.suggestions')) ?></h2>
        <div class="grid">
            <?php foreach ($suggestions as $a): require __DIR__ . '/../partials/card.php'; endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<h2><?= e(tn('count.listings', (int) $result['total'])) ?></h2>
<?php if (!$result['items']): ?>
    <p class="empty"><?= e(t('listing.none_found')) ?></p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($result['items'] as $a): require __DIR__ . '/../partials/card.php'; endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'active' : '' ?>" href="<?= e(url('annonces', $query + ['p' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
