<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

$idAdmin      = requireAdmin();
$utilisateurC = new UtilisateurController();

// Ajout : formUtilisateur.php     Modification : formUtilisateur.php?id=5
$id          = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modeEdition = (bool) $id;
$existant    = null;

if ($modeEdition) {
    $existant = $utilisateurC->getUtilisateurActif($id);
    if (!$existant) {
        setFlash("Cet utilisateur n'existe pas.", 'danger');
        header('Location: listeUtilisateurs.php');
        exit;
    }
}
$estMoi = $modeEdition && $id === $idAdmin;   // l'admin ne peut pas changer son propre rôle / statut

$erreurs = [];
$valeurs = $modeEdition
    ? ['nom' => $existant['nom'], 'prenom' => $existant['prenom'], 'email' => $existant['email'],
       'telephone' => $existant['telephone'] ?? '', 'role' => $existant['role'], 'statut' => $existant['statut']]
    : ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'role' => 'AGRICULTEUR', 'statut' => 'ACTIF'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = [
        'nom'       => trim($_POST['nom'] ?? ''),
        'prenom'    => trim($_POST['prenom'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'role'      => $estMoi ? $existant['role'] : ($_POST['role'] ?? ''),
        'statut'    => $estMoi ? $existant['statut'] : ($_POST['statut'] ?? ''),
    ];
    $motDePasse   = $_POST['motDePasse'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    $erreurs = $utilisateurC->validateInfos($valeurs, $modeEdition ? $id : null)
             + $utilisateurC->validateRoleStatut($valeurs);

    // Mot de passe : obligatoire à l'ajout, facultatif en modification (vide = inchangé)
    if (!$modeEdition || $motDePasse !== '' || $confirmation !== '') {
        $erreurs += $utilisateurC->validateMotDePasse($motDePasse, $confirmation);
    }

    if (empty($erreurs)) {
        if ($modeEdition) {
            $utilisateurC->updateUtilisateur(new Utilisateur(
                $valeurs['nom'], $valeurs['prenom'], $valeurs['email'], $valeurs['telephone'],
                '', $valeurs['role'], $valeurs['statut'], null, $id
            ));
            if ($motDePasse !== '') {
                $utilisateurC->updateMotDePasse($id, $motDePasse);
            }
            setFlash('Utilisateur modifié avec succès.');
        } else {
            $utilisateurC->addUtilisateur(new Utilisateur(
                $valeurs['nom'], $valeurs['prenom'], $valeurs['email'], $valeurs['telephone'],
                password_hash($motDePasse, PASSWORD_DEFAULT), $valeurs['role'], $valeurs['statut']
            ));
            setFlash('Utilisateur ajouté avec succès.');
        }
        header('Location: listeUtilisateurs.php');
        exit;
    }
}
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Utilisateur';
$boActif   = 'listeUtilisateurs.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <h1 class="h3 mb-4 text-gray-800"><?= $modeEdition ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?></h1>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Informations de l'utilisateur</h6>
                        </div>
                        <div class="card-body">
                            <form id="formUtilisateur" action="" method="POST" novalidate data-edition="<?= $modeEdition ? '1' : '0' ?>">
                              <?= champCsrf() ?>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="nom">Nom</label>
                                        <input type="text" class="form-control <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                                               id="nom" name="nom" value="<?= e($valeurs['nom']) ?>">
                                        <div class="ub-erreur" id="erreur-nom"><?= e($erreurs['nom'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="prenom">Prénom</label>
                                        <input type="text" class="form-control <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>"
                                               id="prenom" name="prenom" value="<?= e($valeurs['prenom']) ?>">
                                        <div class="ub-erreur" id="erreur-prenom"><?= e($erreurs['prenom'] ?? '') ?></div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="email">Email</label>
                                        <input type="text" class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                                               id="email" name="email" value="<?= e($valeurs['email']) ?>">
                                        <div class="ub-erreur" id="erreur-email"><?= e($erreurs['email'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="telephone">Téléphone</label>
                                        <input type="text" class="form-control <?= isset($erreurs['telephone']) ? 'is-invalid' : '' ?>"
                                               id="telephone" name="telephone" value="<?= e($valeurs['telephone']) ?>" placeholder="12345678">
                                        <div class="ub-erreur" id="erreur-telephone"><?= e($erreurs['telephone'] ?? '') ?></div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="role">Rôle</label>
                                        <select id="role" name="role" class="form-control" <?= $estMoi ? 'disabled' : '' ?>>
                                            <?php foreach (UtilisateurController::ROLES as $valeur => $libelle): ?>
                                                <option value="<?= e($valeur) ?>" <?= $valeurs['role'] === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="ub-erreur" id="erreur-role"><?= e($erreurs['role'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="statut">Statut</label>
                                        <select id="statut" name="statut" class="form-control" <?= $estMoi ? 'disabled' : '' ?>>
                                            <?php foreach (UtilisateurController::STATUTS as $valeur => $libelle): ?>
                                                <option value="<?= e($valeur) ?>" <?= $valeurs['statut'] === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="ub-erreur" id="erreur-statut"><?= e($erreurs['statut'] ?? '') ?></div>
                                    </div>
                                </div>
                                <?php if ($estMoi): ?>
                                    <p class="small text-muted">Vous ne pouvez pas changer votre propre rôle ni votre statut.</p>
                                <?php endif; ?>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="motDePasse">Mot de passe <?= $modeEdition ? '(laisser vide pour ne pas changer)' : '' ?></label>
                                        <input type="password" class="form-control <?= isset($erreurs['motDePasse']) ? 'is-invalid' : '' ?>"
                                               id="motDePasse" name="motDePasse">
                                        <div class="ub-erreur" id="erreur-motDePasse"><?= e($erreurs['motDePasse'] ?? '') ?></div>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="confirmation">Confirmer le mot de passe</label>
                                        <input type="password" class="form-control <?= isset($erreurs['confirmation']) ? 'is-invalid' : '' ?>"
                                               id="confirmation" name="confirmation">
                                        <div class="ub-erreur" id="erreur-confirmation"><?= e($erreurs['confirmation'] ?? '') ?></div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success">Enregistrer</button>
                                <a href="listeUtilisateurs.php" class="btn btn-secondary">Annuler</a>
                            </form>
                        </div>
                    </div>

                <script src="js/validation-module-utilisateurs.js"></script>
<?php require __DIR__ . '/partials/boBas.php'; ?>
