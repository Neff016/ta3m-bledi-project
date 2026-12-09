<!DOCTYPE html>
<html lang="<?= e(taam_lang()) ?>" dir="<?= e(taam_dir()) ?>" class="no-js">
<head>
  <?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body data-page="<?= e($currentPage ?? '') ?>"<?= !empty($titleKey) ? ' data-title-key="' . e($titleKey) . '"' : '' ?>>
  <?php require __DIR__ . '/includes/loader.php'; ?>
  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="container pb-5">
    <?php if (!empty($_SESSION['flash'])): $fl = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="alert alert-<?= e($fl['type'] ?? 'info') ?> mt-3" role="alert"><?= e($fl['msg'] ?? $fl['message'] ?? '') ?></div>
    <?php endif; ?>
    <?= $content ?>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>