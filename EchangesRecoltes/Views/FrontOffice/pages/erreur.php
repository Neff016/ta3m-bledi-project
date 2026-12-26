<section class="hero">
    <h1><?= (int) $code ?></h1>
    <p><?= e($message) ?></p>
    <a class="btn" href="<?= e(url('annonces')) ?>"><?= e(t('error.back')) ?></a>
</section>
