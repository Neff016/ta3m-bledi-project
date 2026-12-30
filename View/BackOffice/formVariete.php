<?php
/*
 * BackOffice : ajout / modification d'une variété
 * Ajout : formVariete.php     Modification : formVariete.php?id=3
 * Le prix n'est modifiable que par l'admin (règle métier : l'admin fixe le prix).
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Model/VarietyModel.php';

requireAdmin();
$model = new VarietyModel(config::getConnexion());

$id          = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modeEdition = (bool) $id;
$existant    = null;

if ($modeEdition) {
    $existant = $model->findById($id);
    if (!$existant) {
        setFlash("Cette variété n'existe pas.", 'danger');
        header('Location: listeVarietes.php');
        exit;
    }
}

$categories = ['Céréales', 'Oliviers', 'Fruits', 'Légumes', 'Plantes'];
$erreurs    = [];
$valeurs    = $modeEdition
    ? [
        'name' => $existant['name'], 'cat' => $existant['cat'],
        'regions' => $existant['regions'], 'description' => $existant['description'],
        'img' => $existant['img'], 'price' => (string) $existant['price'],
        'sales_count' => (string) $existant['sales_count'], 'stock' => (string) $existant['stock'],
    ]
    : ['name' => '', 'cat' => 'Céréales', 'regions' => '', 'description' => '',
       'img' => '', 'price' => '', 'sales_count' => '0', 'stock' => '50'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = [
        'name'        => trim($_POST['name'] ?? ''),
        'cat'         => in_array($_POST['cat'] ?? '', $categories, true) ? $_POST['cat'] : 'Céréales',
        'regions'     => trim($_POST['regions'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'img'         => trim($_POST['img'] ?? ''),
        'price'       => trim($_POST['price'] ?? ''),
        'sales_count' => trim($_POST['sales_count'] ?? '0'),
        'stock'       => trim($_POST['stock'] ?? '50'),
    ];

    if ($valeurs['name'] === '')            $erreurs['name'] = 'Le nom est obligatoire.';
    if ($valeurs['regions'] === '')         $erreurs['regions'] = 'Les régions sont obligatoires.';
    if ($valeurs['description'] === '')     $erreurs['description'] = 'La description est obligatoire.';
    if ($valeurs['price'] === '' || !is_numeric($valeurs['price']) || (float) $valeurs['price'] < 0)
        $erreurs['price'] = 'Le prix doit être un nombre positif (DT).';
    if (!ctype_digit($valeurs['stock']) || (int) $valeurs['stock'] < 0)
        $erreurs['stock'] = 'Le stock doit être un entier positif.';

    if (empty($erreurs)) {
        $data = [
            'name' => $valeurs['name'], 'cat' => $valeurs['cat'],
            'regions' => $valeurs['regions'], 'description' => $valeurs['description'],
            'img' => $valeurs['img'], 'price' => (float) $valeurs['price'],
            'sales_count' => (int) $valeurs['sales_count'], 'stock' => (int) $valeurs['stock'],
            'created_by_role' => 'admin',
        ];
        if ($modeEdition) {
            $model->update($id, $data, true);   // admin : le prix est mis à jour
            setFlash('Variété modifiée avec succès.');
        } else {
            $model->create($data);
            setFlash('Variété ajoutée avec succès.');
        }
        header('Location: listeVarietes.php');
        exit;
    }
}

$pageTitle   = $modeEdition ? 'Modifier la variété' : 'Ajouter une variété';
$activeNav   = 'varietes';
$contentFile = __DIR__ . '/partials/content-form-variete.php';
require __DIR__ . '/partials/layout.php';
