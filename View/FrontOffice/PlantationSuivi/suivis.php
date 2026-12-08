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
<?php if (!empty($overviewMode)): ?>
    <section class="page-hero page-hero-compact tracking-hero">
        <div><p class="eyebrow">Taam Bledi · Plantations et Suivis</p><h1>Suivi des plantations</h1><p>État actuel et dernières observations enregistrées.</p></div>
        <a class="button button-light" href="<?= $entryPoint ?>?action=plantations">Mes plantations</a>
    </section>
    <section class="stats-grid tracking-stats" aria-label="Statistiques réelles des plantations">
        <article class="stat-card"><span>Plantations</span><strong><?= (int) $stats['plantations'] ?></strong></article>
        <article class="stat-card"><span>En bon état</span><strong class="status-text-good"><?= (int) $stats['bon'] ?></strong></article>
        <article class="stat-card"><span>État moyen</span><strong class="status-text-medium"><?= (int) $stats['moyen'] ?></strong></article>
        <article class="stat-card"><span>À surveiller</span><strong class="status-text-watch"><?= (int) $stats['surveiller'] ?></strong></article>
        <article class="stat-card"><span>Suivis réalisés</span><strong><?= (int) $stats['suivis'] ?></strong></article>
        <article class="stat-card"><span>Mesures de hauteur</span><strong><?= (int) ($stats['mesuresHauteur'] ?? 0) ?></strong></article>
    </section>
    <form class="filter-form tracking-filters" method="get" action="<?= $entryPoint ?>">
        <input type="hidden" name="action" value="suivis">
        <div class="form-field"><label for="recherche">Rechercher par nom</label><input id="recherche" name="recherche" type="search" maxlength="100" value="<?= $e($searchTerm ?? '') ?>" placeholder="Nom de la plantation"></div>
        <div class="form-field"><label for="etat">Filtrer par état actuel</label><select id="etat" name="etat"><option value="">Tous les états</option><?php foreach (['Bon', 'Moyen', 'À surveiller'] as $state): ?><option value="<?= $e($state) ?>" <?= ($stateFilter ?? '') === $state ? 'selected' : '' ?>><?= $e($state) ?></option><?php endforeach; ?></select></div>
        <button class="button button-primary" type="submit">Appliquer</button>
        <?php if (($searchTerm ?? '') !== '' || ($stateFilter ?? '') !== ''): ?><a class="button button-light" href="<?= $entryPoint ?>?action=suivis">Effacer les filtres</a><?php endif; ?>
    </form>
    <?php if (!$plantations): ?>
        <section class="empty-state"><h2>Aucune plantation trouvée</h2><p>Modifiez la recherche ou les filtres pour afficher les plantations correspondantes.</p></section>
    <?php else: ?>
        <section class="tracking-grid" aria-label="Plantations suivies">
            <?php foreach ($plantations as $plantation): ?>
                <?php
                $state = (string) ($plantation['etatActuel'] ?? '');
                $stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$state] ?? 'status-unknown';
                $photo = trim((string) ($plantation['photoActuelle'] ?? ''));
                ?>
                <article class="tracking-card">
                    <div class="tracking-photo">
                        <?php if ($photoIsSafe($photo)): ?><img src="<?= $e($photoUrl($photo)) ?>" alt="Photo de <?= $e($plantation['nom']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">🌱</span><?php endif; ?>
                    </div>
                    <div class="tracking-card-content">
                        <div class="card-heading"><h2><?= $e($plantation['nom']) ?></h2><span class="status-badge <?= $stateClass ?>"><?= $e($state !== '' ? $state : 'Aucun suivi') ?></span></div>
                        <p class="variety"><a class="plantation-variety-link" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>"><?= $e($plantation['varieteNom'] ?: 'Culture / variété non précisée') ?></a></p>
                        <ul class="plantation-details">
                            <li><span class="detail-icon icon-pin" aria-hidden="true"></span><?= $e($plantation['adresse']) ?></li>
                            <li><span class="detail-icon" aria-hidden="true">◫</span><?= $e($plantation['surface']) ?> m²</li>
                            <?php if (!empty($plantation['stadeActuel'])): ?><li><span class="detail-icon" aria-hidden="true">✦</span>Stade : <?= $e($plantation['stadeActuel']) ?></li><?php endif; ?>
                            <?php if (($plantation['hauteurActuelle'] ?? null) !== null): ?><li><span class="detail-icon" aria-hidden="true">↕</span>Hauteur mesurée : <?= $e($plantation['hauteurActuelle']) ?> cm</li><?php endif; ?>
                        </ul>
                        <div class="tracking-meta"><span>Dernier suivi</span><strong><?= $e($plantation['dernierSuivi'] ?: 'Aucun suivi') ?></strong></div>
                        <div class="tracking-meta"><span>Suivis réalisés</span><strong><?= (int) $plantation['nombreSuivis'] ?></strong></div>
                        <a class="button button-primary tracking-detail-link" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>">Voir les détails</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php else: ?>
    <section class="page-hero page-hero-compact">
        <div><p class="eyebrow">Taam Bledi · Plantations et Suivis</p><h1>Historique des suivis</h1><?php if ($plantation): ?><p><?= $e($plantation['nom']) ?> · <?= $e($plantation['adresse']) ?></p><?php else: ?><p>Consultez les observations enregistrées.</p><?php endif; ?></div>
        <?php if ($plantation): ?><a class="button button-light" href="<?= $entryPoint ?>?action=suivi_create&amp;plantation=<?= (int) $plantation['idPlantation'] ?>">+ Ajouter un suivi</a><?php endif; ?>
    </section>
    <?php if ($plantation): ?><p><a href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>">← Retour aux détails de la plantation</a></p><?php endif; ?>
    <?php if (!$suivis): ?><section class="empty-state"><h2>Aucun suivi enregistré</h2><p>Les observations apparaîtront ici après leur enregistrement.</p></section><?php else: ?>
        <section class="table-wrap tracking-history-wrap"><table class="tracking-history-table">
            <thead><tr><th>Date</th><th>Plantation</th><th>État observé</th><th>Arrosage</th><th>Observation</th><th>Photo</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($suivis as $suivi): ?>
                <?php $state = (string) ($suivi['etatNormalise'] ?? $suivi['etat'] ?? ''); $stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$state] ?? 'status-unknown'; ?>
                <tr>
                    <td><?= $e($suivi['dateSuivi']) ?></td>
                    <td><?= $e($suivi['plantationNom']) ?></td>
                    <td><span class="status-badge <?= $stateClass ?>"><?= $e($state) ?></span></td>
                    <td><?= $e($suivi['arrosage'] ?: '—') ?></td>
                    <td><?= $e($suivi['observation'] ?: '—') ?></td>
                    <td><?php if ($photoIsSafe($suivi['photo'] ?? '')): ?><a href="<?= $e($photoUrl($suivi['photo'])) ?>" target="_blank" rel="noopener noreferrer">Voir la photo</a><?php else: ?><?= $e($suivi['photo'] ?: '—') ?><?php endif; ?></td>
                    <td><div class="form-actions"><a href="<?= $entryPoint ?>?action=suivi_update&amp;id=<?= (int) $suivi['idSuivi'] ?>">Modifier</a><form method="post" action="<?= $entryPoint ?>?action=suivi_delete" data-confirm="Supprimer ce suivi ?"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>"><input type="hidden" name="id" value="<?= (int) $suivi['idSuivi'] ?>"><button class="text-button" type="submit">Supprimer</button></form></div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></section>
    <?php endif; ?>
<?php endif; ?>
