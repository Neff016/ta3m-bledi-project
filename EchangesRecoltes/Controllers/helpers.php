<?php

declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

// Paramètre GET texte, sinon $default (?q[]=x refusé).
function get_string(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? null;
    return is_string($value) ? $value : $default;
}

// Numéro de page >= 1, sinon 1.
function get_page(): int
{
    $p = get_string('p', '1');
    if (!ctype_digit($p) || strlen($p) > 6) {
        return 1;
    }
    return max(1, (int) $p);
}

function current_user(): ?array
{
    return \Controllers\Auth::user();   // compte du site Taam Bledi (voir Controllers/Auth.php)
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || $_SESSION['csrf'] === '') {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? null;
    $expected = $_SESSION['csrf'] ?? null;
    if (!is_string($sent) || $sent === '' || !is_string($expected) || !hash_equals($expected, $sent)) {
        http_response_code(419);
        exit(e(t('error.csrf')));
    }
}

// Date selon la langue : « 15/12/2026 » (fr, ar) ou « 15 Dec 2026 » (en).
function date_format_lang(): string
{
    return lang() === 'en' ? 'j M Y' : 'd/m/Y';
}

function date_fr(string $datetime): string
{
    $t = strtotime($datetime);
    return $t ? date(date_format_lang(), $t) : '';
}

/** Date et heure d'un objet date, dans le format de la langue. */
function datetime_text(DateTimeImmutable $d): string
{
    return t('date.at', ['date' => $d->format(date_format_lang()), 'time' => $d->format('H:i')]);
}

/** Date et heure « 08/12/2026 à 14:05 », sans conversion de fuseau horaire. */
function datetime_fr(string $datetime): string
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $datetime);
    return $d ? datetime_text($d) : '';
}

/** Texte d'une notification dans la langue du site ; à défaut, le message enregistré en base. */
function notif_text(Models\Notification $n): string
{
    $cle = 'notif.type.' . $n->getType();
    $titre = (string) $n->getExtra('titreAnnonce', '');
    return $titre !== '' && lang_find($cle) !== null ? t($cle, ['title' => $titre]) : $n->getMessage();
}

// Quantité sans zéros inutiles : « 1 250,5 » (français, arabe) ou « 1,250.5 » (anglais)
function qty(float $value): string
{
    // Arabe : espace insécable, sinon les deux parties du nombre s'affichent à l'envers.
    [$virgule, $milliers] = match (lang()) {
        'en'    => ['.', ','],
        'ar'    => [',', "\u{A0}"],
        default => [',', ' '],
    };
    return rtrim(rtrim(number_format($value, 2, $virgule, $milliers), '0'), $virgule);
}

function category_icon(string $category): string
{
    return ['graines' => '🌱', 'fruits' => '🍊', 'légumes' => '🥕', 'herbes' => '🌿'][$category] ?? '🌾';
}

function status_badge(string $status): string
{
    $class = match ($status) {
        'active', 'acceptée'    => 'ok',
        'échangée'              => 'info',
        'signalée', 'refusée'   => 'danger',
        default                 => 'wait',
    };
    return '<span class="badge badge-' . $class . '">' . e(t_value('status', $status)) . '</span>';
}

// Icône SVG décorative : toujours accompagnée d'un texte ou d'un aria-label.
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true" focusable="false"><use href="'
        . e(asset('Views/BackOffice/assets/img/icons.svg') . '#' . $name) . '"></use></svg>';
}

/** En-tête triable : un deuxième clic inverse le sens. $desc = premier sens décroissant. */
function sort_th(string $label, string $col, array $sort, bool $desc = false): string
{
    $actif = $sort['tri'] === $col;
    $sens = $actif ? ($sort['sens'] === 'asc' ? 'desc' : 'asc') : ($desc ? 'desc' : 'asc');
    $lien = url($sort['page'], ['tri' => $col, 'sens' => $sens] + $sort['query']);
    $aria = $actif ? ' aria-sort="' . ($sort['sens'] === 'asc' ? 'ascending' : 'descending') . '"' : '';
    return '<th scope="col" class="sortable"' . $aria . '><a href="' . e($lien) . '" title="' . e(t('admin.sort_by', ['column' => $label])) . '">'
        . e($label) . ' ' . icon($actif ? 'sort-' . $sort['sens'] : 'sort') . '</a></th>';
}

// État vide illustré d'une liste de l'administration
function empty_state(string $icon, string $text): string
{
    return '<div class="empty"><span class="empty-art">' . icon($icon) . '</span><p>' . e($text) . '</p></div>';
}

// Adresse d'un CSS/JS avec sa date de modification : évite une ancienne version en cache.
function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

function photo_url(string $photo): string
{
    return 'uploads/annonces/' . rawurlencode($photo);
}

// Nom de fichier : « Tomates de Béja » => « tomates-de-beja ».
function slugify(string $text, int $max = 50): string
{
    $accents = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
    ];
    $text = strtr(mb_strtolower($text, 'UTF-8'), $accents);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';  // tout le reste devient un tiret
    $text = trim(substr(trim($text, '-'), 0, $max), '-');
    return $text !== '' ? $text : 'document';
}

// ---- Google Maps (sans clé API). Dans les vues, toujours afficher le résultat avec e().

// Recherche sur la carte : « <lieu>, Tunisie ».
function maps_query(string $lieu): string
{
    $lieu = trim($lieu);
    if ($lieu === '') {
        return 'Tunisie';
    }
    // Évite « Tunis, Tunisie, Tunisie ».
    if (mb_stripos($lieu, 'tunisie', 0, 'UTF-8') !== false) {
        return $lieu;
    }
    return $lieu . ', Tunisie';
}

// Lien de recherche Google Maps.
function maps_url(string $lieu): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(maps_query($lieu));
}

// Carte intégrée (iframe) : zoom de 1 à 20, langue du site.
function maps_embed_url(string $lieu, int $zoom = 11): string
{
    $zoom = max(1, min(20, $zoom));
    return 'https://maps.google.com/maps?q=' . rawurlencode(maps_query($lieu)) . '&z=' . $zoom . '&hl=' . lang() . '&output=embed';
}
