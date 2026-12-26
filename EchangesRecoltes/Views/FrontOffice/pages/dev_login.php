<h1><?= e(t('auth.demo_title')) ?></h1>
<p class="muted"><?= e(t('auth.demo_intro')) ?></p>
<div class="grid">
<?php foreach ($users as $u): ?>
    <form method="post" action="<?= e(url('dev-login')) ?>" class="card card-body">
        <?= csrf_field() ?><input type="hidden" name="idUtilisateur" value="<?= $u->getIdUtilisateur() ?>">
        <h3><?= e($u->getNomComplet()) ?></h3>
        <p class="muted"><?= e($u->getVille()) ?> · <?= $u->isAdmin() ? '<span class="badge badge-info">' . e(t('role.admin')) . '</span>' : e(t('role.membre')) ?></p>
        <button class="btn" type="submit"><?= e(t('auth.sign_in')) ?></button>
    </form>
<?php endforeach; ?>
</div>
