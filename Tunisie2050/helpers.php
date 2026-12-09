<?php
// Escape text before printing it in HTML
function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Same thing, short name used by the back-office views
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Build a URL: url(['page' => 'tounes', 'id' => 2])
function url(array $params = []): string
{
    return BASE_URL . 'index.php' . ($params ? '?' . http_build_query($params) : '');
}

// Lien vers une page du site Taam Bledi principal : site_url('FrontOffice/profil.php')
function site_url(string $chemin = ''): string
{
    return rtrim(dirname(rtrim(BASE_URL, '/')), '/\\') . '/View/' . ltrim($chemin, '/');
}

// Back-office URL: admin_url(['page' => 'regions', 'id' => 2]) => index.php?page=admin-regions&id=2
function admin_url(array $params = []): string
{
    if (isset($params['page'])) {
        $params['page'] = 'admin-' . $params['page'];
    }
    return url($params);
}

// Allowed values of Projection.stressHydrique (used by the admin forms)
const STRESS = ['Faible', 'Modéré', 'Élevé', 'Critique'];

// ---------- CSRF protection ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Hidden input to put in every POST form
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

// +2,1 / −5
function signed(float $v, int $dec = 1): string
{
    return ($v >= 0 ? '+' : '−') . number_format(abs($v), $dec, ',', ' ');
}

// URL of a region photo, or null if the file doesn't exist
function regionImage(?string $file): ?string
{
    $file = basename((string)$file);
    if ($file === '' || !is_file(FO_PATH . 'assets/img/regions/' . $file)) {
        return null;
    }
    return FO_URL . 'assets/img/regions/' . rawurlencode($file);
}

// ---------- Taam Bledi extras: language, theme payload ----------
const TAAM_LANGS = ['fr', 'ar', 'en'];

// Language chosen by the visitor (cookie written by the language switcher), default French
function taam_lang(): string
{
    $l = $_COOKIE['taam_lang'] ?? 'fr';
    return in_array($l, TAAM_LANGS, true) ? $l : 'fr';
}

function taam_dir(): string
{
    return taam_lang() === 'ar' ? 'rtl' : 'ltr';
}

// URL of a crop photo if the file exists (assets/img/crops/<slug>.jpg|png|webp), otherwise null
function cropImage(string $slug): ?string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file(FO_PATH . "assets/img/crops/$slug.$ext")) {
            return FO_URL . "assets/img/crops/$slug.$ext";
        }
    }
    return null;
}

// Data shared with every front-office page (read by assets/js/taam-app.js)
function taam_boot(): array
{
    require_once __DIR__ . '/Model/Ville.php';
    require_once __DIR__ . '/Model/Projection.php';

    $regions = [];
    foreach (Ville::findAll() as $v) {
        $regions[] = [
            'id'    => $v->idVille,
            'nom'   => $v->nom,
            'gouv'  => $v->gouvernorat,
            'lat'   => $v->latitude,
            'lng'   => $v->longitude,
            'url'   => url(['page' => 'tounes', 'id' => $v->idVille]),
        ];
    }

    // crop name => regions where it is threatened at the latest horizon
    $threats = [];
    $years = Projection::years();
    if ($years) {
        $names = [];
        foreach (Ville::findAll() as $v) {
            $names[$v->idVille] = $v->nom;
        }
        foreach (Projection::findByYear($years[count($years) - 1]) as $p) {
            foreach ($p->cultures() as $c) {
                $threats[mb_strtolower($c)][] = $names[$p->idVille] ?? '';
            }
        }
    }

    $images = [];
    foreach (glob(FO_PATH . 'assets/img/crops/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $f) {
        $slug = pathinfo($f, PATHINFO_FILENAME);
        $images[$slug] = cropImage($slug);
    }

    return [
        'lang'     => taam_lang(),
        'csrf'     => csrf_token(),
        'base'     => FO_URL,
        'year'     => $years ? $years[count($years) - 1] : 2050,
        'regions'  => $regions,
        'threats'  => $threats,
        'cropImg'  => $images,
        'today'    => date('Y-m-d'),
        'urls'     => [
            'home'      => url(['page' => 'tounes']),
            'cultures'  => url(['page' => 'cultures']),
            'carte'     => url(['page' => 'carte']),
            'decouvrir' => url(['page' => 'decouvrir']),
            'missions'  => url(['page' => 'missions']),
            'profil'    => url(['page' => 'profil']),
            'comparer'  => url(['page' => 'comparer']),
            'feedback'  => url(['page' => 'feedback-send']),
        ],
    ];
}
