<?php
$needsAdmin = $needsAdmin ?? false;
$error = $error ?? null;
$success = $success ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Taam Bledi</title>
    <style>
        body{margin:0;background:#f4f6fb;color:#16203a;font:16px system-ui,sans-serif}
        main{max-width:440px;margin:8vh auto;padding:24px}
        section{background:#fff;border:1px solid #dde3f1;border-radius:14px;padding:28px;margin-bottom:20px}
        h1,h2{margin-top:0}
        label{display:block;margin:14px 0 5px}
        input,select,button{box-sizing:border-box;width:100%;padding:11px;border:1px solid #cbd3e1;border-radius:7px;font:inherit}
        button{margin-top:18px;background:#1b3a9e;color:#fff;border:0;cursor:pointer}
        .message{padding:12px;border-radius:7px;background:#eef3ff;margin:12px 0}
    </style>
</head>
<body>
<main>
    <section>
        <h1>Connexion au backoffice</h1>
        <?php if ($error): ?><p class="message" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="message" role="status"><?= e($success) ?></p><?php endif; ?>
        <form method="post" action="index.php?page=login&action=login">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label for="login-email">Adresse e-mail</label>
            <input id="login-email" type="email" name="email" autocomplete="email" required>
            <label for="login-password">Mot de passe</label>
            <input id="login-password" type="password" name="password" autocomplete="current-password" required>
            <button type="submit">Se connecter</button>
        </form>
    </section>

    <section>
        <h2>Créer un compte agriculteur</h2>
        <form method="post" action="index.php?page=login&action=register">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="role" value="farmer">
            <label for="register-name">Nom complet</label>
            <input id="register-name" type="text" name="name" autocomplete="name" required>
            <label for="register-email">Adresse e-mail</label>
            <input id="register-email" type="email" name="email" autocomplete="email" required>
            <label for="register-password">Mot de passe (6 caractères minimum)</label>
            <input id="register-password" type="password" name="password" minlength="6" autocomplete="new-password" required>
            <button type="submit">Créer mon compte</button>
        </form>
    </section>

    <?php if ($needsAdmin): ?>
    <section>
        <h2>Créer le premier administrateur</h2>
        <form method="post" action="index.php?page=login&action=setupAdmin">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label for="admin-name">Nom complet</label>
            <input id="admin-name" type="text" name="name" autocomplete="name" required>
            <label for="admin-email">Adresse e-mail</label>
            <input id="admin-email" type="email" name="email" autocomplete="email" required>
            <label for="admin-password">Mot de passe (6 caractères minimum)</label>
            <input id="admin-password" type="password" name="password" minlength="6" autocomplete="new-password" required>
            <button type="submit">Créer l’administrateur</button>
        </form>
    </section>
    <?php endif; ?>
</main>
</body>
</html>