<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/BadgeController.php';
require_once __DIR__ . '/../../Controller/UploadHelper.php';

requireAdmin();
$badgeC = new BadgeController();

// Ajout : formBadge.php     Modification : formBadge.php?id=3
$id          = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modeEdition = (bool) $id;
$existant    = null;

if ($modeEdition) {
    $existant = $badgeC->getBadge($id);
    if (!$existant) {
        setFlash("Ce badge n'existe pas.", 'danger');
        header('Location: listeBadges.php');
        exit;
    }
}

$erreurs = [];
$valeurs = $modeEdition
    ? ['nom' => $existant['nom'], 'points' => (string) $existant['points'],
       'description' => $existant['description'], 'critere' => $existant['critere']]
    : ['nom' => '', 'points' => '', 'description' => '', 'critere' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = [
        'nom'         => trim($_POST['nom'] ?? ''),
        'points'      => trim($_POST['points'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'critere'     => trim($_POST['critere'] ?? ''),
    ];
    $erreurs = $badgeC->validateBadge($valeurs, $modeEdition ? $id : null);

    // Icône (facultative) : on l'enregistre seulement si le reste est correct
    $icone = $existant['icone'] ?? null;
    if (empty($erreurs) && fichierEnvoye($_FILES['icone'] ?? null)) {
        $upload = uploadImage($_FILES['icone'], 'badges');
        if ($upload['ok']) {
            if ($modeEdition) {
                supprimerImage($existant['icone'], 'badges');   // remplace l'ancienne
            }
            $icone = $upload['fichier'];
        } else {
            $erreurs['icone'] = $upload['erreur'];
        }
    }

    if (empty($erreurs)) {
        $badge = new Badge(
            $valeurs['nom'], $valeurs['description'], $valeurs['critere'],
            (int) $valeurs['points'], $icone, $modeEdition ? $id : null
        );
        if ($modeEdition) {
            $badgeC->updateBadge($badge);
            setFlash('Badge modifié avec succès.');
        } else {
            $badgeC->addBadge($badge);
            setFlash('Badge ajouté avec succès.');
        }
        header('Location: listeBadges.php');
        exit;
    }
}
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Badge';
$boActif   = 'listeBadges.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <h1 class="h3 mb-4 text-gray-800"><?= $modeEdition ? 'Modifier un badge' : 'Ajouter un badge' ?></h1>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Informations du badge</h6>
                        </div>
                        <div class="card-body">
                            <form id="formBadge" action="" method="POST" enctype="multipart/form-data" novalidate>
                              <?= champCsrf() ?>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="nom">Nom du badge</label>
                                        <input type="text" class="form-control <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                                               id="nom" name="nom" value="<?= e($valeurs['nom']) ?>">
                                        <div class="ub-erreur" id="erreur-nom"><?= e($erreurs['nom'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="points">Points</label>
                                        <input type="text" class="form-control <?= isset($erreurs['points']) ? 'is-invalid' : '' ?>"
                                               id="points" name="points" value="<?= e($valeurs['points']) ?>" placeholder="Ex : 10">
                                        <div class="ub-erreur" id="erreur-points"><?= e($erreurs['points'] ?? '') ?></div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea class="form-control <?= isset($erreurs['description']) ? 'is-invalid' : '' ?>"
                                              id="description" name="description" rows="3"><?= e($valeurs['description']) ?></textarea>
                                    <div class="ub-erreur" id="erreur-description"><?= e($erreurs['description'] ?? '') ?></div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="critere">Critère d'obtention</label>
                                        <input type="text" class="form-control <?= isset($erreurs['critere']) ? 'is-invalid' : '' ?>"
                                               id="critere" name="critere" value="<?= e($valeurs['critere']) ?>" placeholder="Ex : 5 plantations ajoutées">
                                        <div class="ub-erreur" id="erreur-critere"><?= e($erreurs['critere'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="icone">Icône (facultatif : JPG, PNG, WEBP, GIF, 2 Mo max)</label>
                                        <?php if (!empty($existant['icone'])): ?>
                                            <div class="mb-2">
                                                <img src="../FrontOffice/assets/img/uploads/badges/<?= e($existant['icone']) ?>" alt="" class="ub-icone-table">
                                                <span class="small text-muted ml-2">Icône actuelle</span>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control-file" id="icone" name="icone">
                                        <div class="ub-erreur" id="erreur-icone"><?= e($erreurs['icone'] ?? '') ?></div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success">Enregistrer</button>
                                <a href="listeBadges.php" class="btn btn-secondary">Annuler</a>
                            </form>
                        </div>
                    </div>

                <script src="js/validation-module-utilisateurs.js"></script>
<?php require __DIR__ . '/partials/boBas.php'; ?>
