<?php
/*
 * MENU PRINCIPAL DU SITE — un seul fichier pour toutes les pages :
 * site (View/FrontOffice), Tunisie 2050, Ateliers, Échanges de récoltes, Plantations et suivis.
 *
 * Pour ajouter, renommer ou déplacer une page du menu : modifier seulement le tableau $menuGroupes ci-dessous.
 * Les liens sont absolus (/ta3m-bledi-project/...), ils marchent donc depuis n'importe quel dossier.
 * La rubrique et la page actives sont trouvées toutes seules à partir de l'adresse de la page.
 */
require_once __DIR__ . '/racine.php';

// Tout est dans une fonction : les variables du menu ne se mélangent pas avec celles de la page.
(static function (): void {
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

$R  = tb_racine();                                    // ex : /ta3m-bledi-project
$FO = $R . '/View/FrontOffice/';
$tr = function (string $texte): string {             // traduction serveur si disponible (pages PHP du site)
    return function_exists('te') ? te($texte) : htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
};

$T50 = $R . '/Tunisie2050/index.php?page=';
$AT  = $R . '/Ateliers/Front_Office/index.php?page=';
$EC  = $R . '/EchangesRecoltes/index.php?page=';

$menuGroupes = [
    'decouvrir' => ['Découvrir', $FO . 'about.php', [
        ['Tunisie 2050', $T50 . 'tounes', [
            ['Régions', $T50 . 'tounes'], ['Carte interactive', $T50 . 'carte'], ['Cultures menacées', $T50 . 'cultures'],
            ['Découvrir les cultures', $T50 . 'decouvrir'], ["Avant · Aujourd'hui · 2050", $T50 . 'comparer'],
            ['Missions', $T50 . 'missions'], ['Mon parcours 2050', $T50 . 'profil'],
        ]],
        ['Produits du terroir', $FO . 'services.php'],
        ['Blog', $FO . 'blog.php'],
        ['À propos', $FO . 'about.php'],
    ]],
    'echanges' => ['Échanges', $EC . 'annonces', [
        ['Annonces', $EC . 'annonces'], ['Carte des échanges', $EC . 'carte'], ['Publier une annonce', $EC . 'annonce-create'],
        ['Mes annonces', $EC . 'mes-annonces'], ['Mes propositions', $EC . 'mes-propositions'], ['Messages', $EC . 'messages'],
    ]],
    'communaute' => ['Communauté', $AT . 'ateliers', [
        ['Ateliers', $AT . 'ateliers'], ['Calendrier des ateliers', $AT . 'calendrier'], ['Mes inscriptions', $AT . 'mes-inscriptions'],
        ['Terrains de la communauté', $FO . 'terrainsCommunaute.php'], ['Témoignages', $FO . 'testimonials.php'],
    ]],
    'exploitation' => ['Mon exploitation', $FO . 'tableauDeBord.php', [
        ['Tableau de bord', $FO . 'tableauDeBord.php'], ['Mes terrains', $FO . 'mesTerrains.php'], ['Mes récoltes', $FO . 'mesRecoltes.php'],
        ['Mes plantations', $R . '/index.php?action=plantations'], ['Mes suivis', $R . '/index.php?action=suivis'],
        ['Recommandation IA', $FO . 'recommandation.php'], ["Consommation d'eau", $FO . 'consommationEau.php'],
        ['Bilan environnemental', $FO . 'bilanEnvironnemental.php'],
    ]],
];

// ---------- Page courante (pour allumer la bonne rubrique) ----------
$ici     = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '#');
$cheminI = (string) parse_url($ici, PHP_URL_PATH);
parse_str((string) parse_url($ici, PHP_URL_QUERY), $paramsI);
$memePage = function (string $lien) use ($cheminI, $paramsI): bool {
    parse_str((string) parse_url($lien, PHP_URL_QUERY), $p);
    if (rtrim((string) parse_url($lien, PHP_URL_PATH), '/') !== rtrim($cheminI, '/')) {
        return false;
    }
    foreach (['page', 'action'] as $cle) {
        if (isset($p[$cle]) && ($paramsI[$cle] ?? '') !== $p[$cle]) {
            return false;
        }
    }
    return true;
};
$menuActif = match (true) {
    str_contains($cheminI, '/Tunisie2050/')                                           => 'decouvrir',
    str_contains($cheminI, '/EchangesRecoltes/')                                      => 'echanges',
    str_contains($cheminI, '/Ateliers/')                                              => 'communaute',
    str_ends_with($cheminI, '/index.php') && !str_contains($cheminI, '/View/')        => 'exploitation',   // Plantations et suivis
    default => '',
};
if ($menuActif === '') {
    foreach ($menuGroupes as $cle => [, , $items]) {
        foreach ($items as $it) {
            foreach (isset($it[2]) ? $it[2] : [$it] as $sous) {
                if ($memePage($sous[1])) { $menuActif = $cle; break 3; }
            }
        }
    }
}
$accueilActif = str_ends_with($cheminI, '/View/FrontOffice/index.php') || str_ends_with($cheminI, '/View/FrontOffice/');
$classe = fn(bool $actif): string => $actif ? ' class="active"' : '';
?>
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="<?= $FO ?>index.php"<?= $classe($accueilActif) ?>><?= $tr('Accueil') ?></a></li>
<?php foreach ($menuGroupes as $cle => [$titre, $lienTitre, $items]): ?>
          <li class="dropdown"><a href="<?= htmlspecialchars($lienTitre) ?>"<?= $classe($menuActif === $cle) ?>><span><?= $tr($titre) ?></span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
<?php foreach ($items as $it): ?>
<?php if (isset($it[2])): ?>
              <li class="dropdown"><a href="<?= htmlspecialchars($it[1]) ?>"><span><?= $tr($it[0]) ?></span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
                <ul>
<?php foreach ($it[2] as [$l, $u]): ?>
                  <li><a href="<?= htmlspecialchars($u) ?>"<?= $classe($memePage($u)) ?>><?= $tr($l) ?></a></li>
<?php endforeach; ?>
                </ul>
              </li>
<?php else: ?>
              <li><a href="<?= htmlspecialchars($it[1]) ?>"<?= $classe($memePage($it[1])) ?>><?= $tr($it[0]) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
            </ul>
          </li>
<?php endforeach; ?>
<?php if (!empty($_SESSION['user_id'])): $prenomMenu = (string) ($_SESSION['prenom'] ?? ''); ?>
          <li class="dropdown"><a href="#"<?= $classe(in_array(basename($cheminI), ['profil.php', 'mesBadges.php', 'securite.php'], true)) ?>>
              <span class="d-inline-flex align-items-center"><span class="ub-menu-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($prenomMenu, 0, 1))) ?></span><?= htmlspecialchars($prenomMenu) ?></span>
              <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="<?= $FO ?>profil.php"<?= $classe($memePage($FO . 'profil.php')) ?>><?= $tr('Mon profil') ?></a></li>
              <li><a href="<?= $FO ?>mesBadges.php"<?= $classe($memePage($FO . 'mesBadges.php')) ?>><?= $tr('Mes badges') ?></a></li>
              <?php if (strtoupper((string) ($_SESSION['role'] ?? '')) === 'ADMIN'): ?><li><a href="<?= $R ?>/View/BackOffice/dashboard.php"><?= $tr('Back Office') ?></a></li><?php endif; ?>
              <li><a href="<?= $FO ?>deconnexion.php"><?= $tr('Déconnexion') ?></a></li>
            </ul>
          </li>
<?php else: ?>
          <li><a href="<?= $FO ?>connexion.php"<?= $classe(in_array(basename($cheminI), ['connexion.php', 'inscription.php'], true)) ?>><?= $tr('Connexion') ?></a></li>
<?php endif; ?>
          <li><a href="<?= $FO ?>contact.php"<?= $classe($memePage($FO . 'contact.php')) ?>><?= $tr('Contact') ?></a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
<?php
})();
