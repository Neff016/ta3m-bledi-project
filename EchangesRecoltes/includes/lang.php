<?php

declare(strict_types=1);

/**
 * Langues du site : français (défaut), arabe, anglais.
 *
 *   t('nav.map')                         texte de la langue actuelle
 *   t('error.min', ['min' => 3])         remplace « :min » par 3
 *   tn('count.listings', 5)              forme correcte selon le nombre (« 5 annonces »)
 *
 * t() et tn() renvoient du texte BRUT : dans les vues, toujours écrire e(t('...')).
 */

// Liste blanche : code => libellé et drapeau du sélecteur, sens d'écriture
const LANGUES = [
    'fr' => ['label' => 'FR',      'flag' => 'fr', 'dir' => 'ltr'],
    'ar' => ['label' => 'العربية', 'flag' => 'tn', 'dir' => 'rtl'],
    'en' => ['label' => 'EN',      'flag' => 'gb', 'dir' => 'ltr'],
];
const LANGUE_DEFAUT = 'fr';
const LANGUE_COOKIE = 'lang';

/** Langue valide de la liste blanche, sinon null (refuse aussi les tableaux : ?lang[]=x). */
function lang_valid(mixed $code): ?string
{
    return is_string($code) && isset(LANGUES[$code]) ? $code : null;
}

/** Langue choisie : ?lang=, puis la langue du site (cookie taam_lang), puis session, puis cookie, puis français. */
function lang_detect(): string
{
    $choix = lang_valid($_GET['lang'] ?? null);
    if ($choix !== null) {
        $_SESSION['lang'] = $choix;
        $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        setcookie(LANGUE_COOKIE, $choix, [
            'expires'  => time() + 365 * 24 * 3600,   // 1 an
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        // même choix pour le reste du site Taam Bledi (lu aussi par outils-site.js, donc sans httponly)
        setcookie('taam_lang', $choix, ['expires' => time() + 365 * 24 * 3600, 'path' => '/', 'secure' => $isHttps, 'samesite' => 'Lax']);
        $_COOKIE['taam_lang'] = $choix;
        return $choix;
    }
    // Langue choisie avec le bouton FR / EN / AR du site Taam Bledi (cookie « taam_lang », voir outils-site.js)
    return lang_valid($_COOKIE['taam_lang'] ?? null)
        ?? lang_valid($_SESSION['lang'] ?? null)
        ?? lang_valid($_COOKIE[LANGUE_COOKIE] ?? null)
        ?? LANGUE_DEFAUT;
}

/** Langue actuelle ('fr', 'ar' ou 'en'). lang('en') la change pour la requête en cours seulement. */
function lang(?string $nouvelle = null): string
{
    static $actuelle = null;
    if ($nouvelle !== null) {
        $actuelle = lang_valid($nouvelle) ?? LANGUE_DEFAUT;
    }
    return $actuelle ??= lang_detect();
}

/** Sens d'écriture : 'rtl' pour l'arabe, sinon 'ltr'. */
function lang_dir(): string
{
    return LANGUES[lang()]['dir'];
}

/** Exécute $fn dans une autre langue, puis revient à la langue actuelle. */
function with_lang(string $code, callable $fn): mixed
{
    $avant = lang();
    lang($code);
    try {
        return $fn();
    } finally {
        lang($avant);
    }
}

/** Langue des PDF : Dompdf n'affiche pas correctement l'arabe, donc les PDF restent en français dans ce cas. */
function pdf_lang(): string
{
    return lang() === 'ar' ? 'fr' : lang();
}

/** Tableau des textes d'une langue (le fichier n'est lu qu'une fois). */
function lang_texts(string $code): array
{
    static $textes = [];
    return $textes[$code] ??= require __DIR__ . '/../lang/' . $code . '.php';
}

/** Texte trouvé dans la langue actuelle, sinon en français, sinon null. */
function lang_find(string $key): string|array|null
{
    return lang_texts(lang())[$key] ?? lang_texts(LANGUE_DEFAUT)[$key] ?? null;
}

/** ['min' => 3] : remplace « :min » par « 3 » dans le texte. */
function lang_replace(string $text, array $params): string
{
    $pairs = [];
    foreach ($params as $name => $value) {
        $pairs[':' . $name] = (string) $value;
    }
    return strtr($text, $pairs);
}

/** Texte traduit (brut). Clé absente : texte français ; absente partout : la clé elle-même. */
function t(string $key, array $params = []): string
{
    $text = lang_find($key);
    return is_string($text) ? lang_replace($text, $params) : $key;
}

/**
 * Texte traduit DÉJÀ échappé, dont les paramètres sont du HTML sûr.
 * À utiliser quand une phrase contient un lien ou du gras : t_html('x', ['link' => '<a …>' . e(…) . '</a>']).
 */
function t_html(string $key, array $html = []): string
{
    return lang_replace(e(t($key)), $html);
}

/** Forme du pluriel. Arabe : 1, 2, 3 à 10, 11 à 99, puis les centaines (et zéro). */
function plural_form(int $n): string
{
    if (lang() === 'ar') {
        $reste = $n % 100;
        return match (true) {
            $n === 1                      => 'one',
            $n === 2                      => 'two',
            $reste >= 3 && $reste <= 10   => 'few',
            $reste >= 11                  => 'many',
            default                       => 'other',
        };
    }
    if (lang() === 'en') {
        return $n === 1 ? 'one' : 'other';
    }
    return $n < 2 ? 'one' : 'other';   // français : 0 et 1 au singulier
}

/** Texte qui dépend d'un nombre ; dans les fichiers de langue, la clé contient un tableau de formes. */
function tn(string $key, int $n, array $params = []): string
{
    $formes = lang_find($key);
    if (!is_array($formes)) {
        return $key;
    }
    return lang_replace($formes[plural_form($n)] ?? $formes['other'], $params + ['n' => $n]);
}

/** Libellé traduit d'une valeur fixe de la base (catégorie, unité, statut, rôle). */
function t_value(string $groupe, string $valeur): string
{
    $text = lang_find($groupe . '.' . $valeur);
    return is_string($text) ? $text : $valeur;
}

/** Liens du sélecteur : même page et mêmes paramètres GET, seule la langue change. */
function lang_links(): array
{
    $links = [];
    foreach (LANGUES as $code => $infos) {
        $links[$code] = [
            'label'  => $infos['label'],
            'flag'   => asset('Views/shared/flags/' . $infos['flag'] . '.svg'),
            'dir'    => $infos['dir'],
            'url'    => 'index.php?' . http_build_query(array_merge($_GET, ['lang' => $code])),
            'active' => $code === lang(),
        ];
    }
    return $links;
}

/** Textes JavaScript (clés « js.* »), en JSON sûr pour une balise <script>. */
function lang_js(): string
{
    $textes = [];
    foreach (lang_texts(LANGUE_DEFAUT) as $key => $inutile) {
        if (str_starts_with($key, 'js.')) {
            $textes[substr($key, 3)] = t($key);
        }
    }
    return json_encode($textes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
