<?php
/*
 * Action : supprimer une variété (Back Office, admin)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Model/VarietyModel.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        (new VarietyModel(config::getConnexion()))->delete($id);
        setFlash('Variété supprimée avec succès.');
    } else {
        setFlash('Variété introuvable.', 'danger');
    }
}

header('Location: listeVarietes.php');
exit;
