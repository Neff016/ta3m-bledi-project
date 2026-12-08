<?php
/*
 * Action : valider / remettre en attente / supprimer un témoignage (Back Office, admin)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Model/TestimonialModel.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $model  = new TestimonialModel(config::getConnexion());

    if ($id) {
        if (isset($_POST['supprimer'])) {
            $model->delete($id);
            setFlash('Témoignage supprimé.');
        } else {
            $statut = ($_POST['statut'] ?? '') === 'Validé' ? 'Validé' : 'En attente';
            $model->updateStatus($id, $statut);
            setFlash($statut === 'Validé' ? 'Témoignage validé et publié.' : 'Témoignage remis en attente.');
        }
    } else {
        setFlash('Témoignage introuvable.', 'danger');
    }
}

header('Location: listeTemoignages.php');
exit;
