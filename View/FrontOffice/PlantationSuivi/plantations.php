<?php
$entryPoint = $entryPoint ?? 'plantations.php';
$photoBasePath = $photoBasePath ?? '../../';
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$photoIsSafe = static function ($value): bool {
    $photo = trim((string) ($value ?? ''));
    if ($photo === '' || str_contains($photo, '..')) {
        return false;
    }
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return true;
    }
    return preg_match('#^/?[A-Za-z0-9_-]+(?:/[A-Za-z0-9_.-]+)*\.(?:jpe?g|png|gif|webp)$#i', $photo) === 1;
};
$photoUrl = static function ($value) use ($photoBasePath): string {
    $photo = trim((string) ($value ?? ''));
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return $photo;
    }
    return rtrim($photoBasePath, '/') . '/' . ltrim($photo, '/');
};
?>
<section class="page-hero page-hero-compact">
    <div><p class="eyebrow">Taam Bledi · Plantations et Suivis</p><h1>Mes plantations</h1><p>Consultez les cultures et les observations enregistrées.</p></div>
    <a class="button button-light" href="<?= $entryPoint ?>?action=plantation_create">+ Ajouter une plantation</a>
</section>
<?php if ($flash): ?><div class="flash flash-success" role="status"><?= $e($flash) ?></div><?php endif; ?>
<section class="stats-grid plantation-summary-stats" aria-label="Totaux calculés depuis la base">
    <article class="stat-card"><span>Plantations enregistrées</span><strong><?= (int) $summary['plantations'] ?></strong></article>
    <article class="stat-card"><span>Suivis enregistrés</span><strong><?= (int) $summary['suivis'] ?></strong></article>
    <article class="stat-card"><span>Cultures au catalogue</span><strong><?= (int) $summary['culturesCatalogue'] ?></strong></article>
</section>
<?php if (!$plantations): ?>
    <section class="empty-state"><h2>Votre première plantation vous attend</h2><p>Ajoutez une plantation pour commencer son suivi.</p><a class="button button-primary" href="<?= $entryPoint ?>?action=plantation_create">Ajouter une plantation</a></section>
<?php else: ?>
    <section class="plantation-list" aria-label="Liste de mes plantations">
        <?php foreach ($plantations as $p): ?>
            <article class="plantation-card">
                <a class="plantation-card-image" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $p['idPlantation'] ?>" aria-label="Voir les détails de <?= $e($p['nom']) ?>">
                    <?php if ($photoIsSafe($p['photoActuelle'] ?? '')): ?><img src="<?= $e($photoUrl($p['photoActuelle'])) ?>" alt="Photo de <?= $e($p['nom']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">🌱</span><?php endif; ?>
                </a>
                <div class="card-content">
                    <?php
                    $currentState = (string) ($p['etatActuel'] ?? '');
                    $stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$currentState] ?? 'status-unknown';
                    ?>
                    <div class="card-heading"><h2><?= $e($p['nom']) ?></h2><span class="status-badge <?= $stateClass ?>"><?= $e($currentState !== '' ? $currentState : 'Aucun suivi') ?></span></div>
                    <p class="variety"><a class="plantation-variety-link" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $p['idPlantation'] ?>"><?= $e($p['varieteNom'] ?: 'Culture / variété non précisée') ?></a></p>
                    <ul class="plantation-details">
                        <li><span class="detail-icon icon-pin" aria-hidden="true"></span>Localisation : <?= $e($p['adresse']) ?></li>
                        <li><span class="detail-icon" aria-hidden="true">◫</span>Surface : <?= $e($p['surface']) ?> m²</li>
                        <li><span class="detail-icon icon-calendar" aria-hidden="true"></span>Plantée le <?= $e($p['dateCreation']) ?></li>
                        <?php if (!empty($p['stadeActuel'])): ?><li><span class="detail-icon" aria-hidden="true">✦</span>Stade : <?= $e($p['stadeActuel']) ?></li><?php endif; ?>
                        <?php if (($p['hauteurActuelle'] ?? null) !== null): ?><li><span class="detail-icon" aria-hidden="true">↕</span>Dernière hauteur mesurée : <?= $e($p['hauteurActuelle']) ?> cm</li><?php endif; ?>
                    </ul>
                </div>
                <div class="card-footer-links">
                    <a class="card-footer-link" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $p['idPlantation'] ?>">Voir les détails</a>
                    <a class="card-footer-link" href="<?= $entryPoint ?>?action=suivis&amp;plantation=<?= (int) $p['idPlantation'] ?>">Voir les suivis</a>
                    <a class="card-footer-link" href="<?= $entryPoint ?>?action=plantation_update&amp;id=<?= (int) $p['idPlantation'] ?>">Modifier</a>
                    <form class="card-footer-form" method="post" action="<?= $entryPoint ?>?action=plantation_delete" data-confirm="Supprimer cette plantation et tous ses suivis ?">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $p['idPlantation'] ?>">
                        <button class="card-footer-link" type="submit">Supprimer</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
