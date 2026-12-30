<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expirée. Recharge la page et réessaie.');
    }
}

/*
 * Connexion unique avec le site Taam Bledi : on utilise le compte connecté sur le site
 * (même session PHP : $_SESSION['user_id'], 'prenom', 'nom', 'role' = 'ADMIN' / 'AGRICULTEUR').
 * Le module garde sa table `users` (clé étrangère des inscriptions) : on y crée automatiquement
 * une ligne liée au compte du site (même email) la première fois.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $idSite = (int) $_SESSION['user_id'];
    $memo = $_SESSION['atelier_user'] ?? null;
    if (is_array($memo) && (int) ($memo['site_id'] ?? 0) === $idSite) {
        return $memo;
    }

    $pdo = db();
    $req = $pdo->prepare('SELECT nom, prenom, email, role FROM utilisateur WHERE id = :id');
    $req->execute(['id' => $idSite]);
    $compte = $req->fetch();
    if (!$compte) {
        return null;
    }
    $nom  = trim($compte['prenom'] . ' ' . $compte['nom']);
    $role = strtoupper((string) $compte['role']) === 'ADMIN' ? 'admin' : 'user';

    $req = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $req->execute(['email' => $compte['email']]);
    $id = $req->fetchColumn();
    if ($id === false) {
        $req = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
        $req->execute([
            'name'     => $nom,
            'email'    => $compte['email'],
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),   // pas utilisé : on se connecte sur le site
            'role'     => $role,
        ]);
        $id = $pdo->lastInsertId();
    } else {
        $pdo->prepare('UPDATE users SET name = :name, role = :role WHERE id = :id')->execute(['name' => $nom, 'role' => $role, 'id' => $id]);
    }

    $_SESSION['atelier_user'] = ['site_id' => $idSite, 'id' => (int) $id, 'name' => $nom, 'email' => $compte['email'], 'role' => $role];
    return $_SESSION['atelier_user'];
}

// Adresse d'une page du site Taam Bledi : site_url('FrontOffice/connexion.php')
function site_url(string $chemin = ''): string
{
    return SITE_URL . ltrim($chemin, '/');
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return is_logged_in() && (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(site_url('FrontOffice/connexion.php'));
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        redirect(site_url('FrontOffice/connexion.php'));
    }
    if (!is_admin()) {
        http_response_code(403);
        redirect(FRONT_OFFICE_URL . '?page=ateliers');
    }
}

function require_user(): void
{
    if (!is_logged_in()) {
        redirect(site_url('FrontOffice/connexion.php'));
    }
    if (is_admin()) {
        // Un administrateur ne s'inscrit pas : il voit toutes les inscriptions dans le Back Office
        redirect(BACK_OFFICE_URL . '?page=admin-inscriptions');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
