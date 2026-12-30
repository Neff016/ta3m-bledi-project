<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/PlantationModel.php';
require_once __DIR__ . '/../Model/SuiviModel.php';
require_once __DIR__ . '/AuthGuard.php';

/** Contrôleur dédié aux opérations du module Suivi. */
final class SuiviController
{
    private PlantationModel $plantations;
    private SuiviModel $suivis;
    private bool $demoMode;

    public function __construct(?PlantationModel $plantations = null, ?SuiviModel $suivis = null, bool $demoMode = false)
    {
        $this->plantations = $plantations ?? new PlantationModel();
        $this->suivis = $suivis ?? new SuiviModel();
        $this->demoMode = $demoMode;
    }

    public function index(int $userId): void
    {
        $plantationId = filter_var($_GET['plantation'] ?? null, FILTER_VALIDATE_INT);
        if ($plantationId) {
            $plantation = $this->plantations->findForUser((int) $plantationId, $userId);
            if (!$plantation) {
                $this->notFound();
                return;
            }
            $this->render('front/suivis.php', [
                'overviewMode' => false,
                'suivis' => $this->suivis->forPlantation((int) $plantationId, $userId),
                'plantation' => $plantation,
                'csrfToken' => $this->csrfToken(),
            ], 'Suivis de la plantation | Taam Bledi');
            return;
        }

        $search = isset($_GET['recherche']) && is_scalar($_GET['recherche'])
            ? trim((string) $_GET['recherche'])
            : '';
        $search = function_exists('mb_substr') ? mb_substr($search, 0, 100, 'UTF-8') : substr($search, 0, 100);
        $state = isset($_GET['etat']) && is_scalar($_GET['etat']) ? (string) $_GET['etat'] : '';
        if (!in_array($state, ['Bon', 'Moyen', 'À surveiller'], true)) {
            $state = '';
        }
        $stats = $this->plantations->trackingSummaryForUser($userId);
        $stats['suivis'] = $this->suivis->countForUser($userId);
        $stats['mesuresHauteur'] = $this->suivis->countHeightMeasurementsForUser($userId);
        $this->render('front/suivis.php', [
            'overviewMode' => true,
            'plantations' => $this->suivis->plantationOverviewForUser($userId, $search, $state),
            'stats' => $stats,
            'searchTerm' => $search,
            'stateFilter' => $state,
            'csrfToken' => $this->csrfToken(),
        ], 'Mes suivis | Taam Bledi');
    }

    public function form(?int $id, int $userId): void
    {
        $existing = $id ? $this->suivis->findForUser($id, $userId) : null;
        if ($id && !$existing) {
            $this->notFound();
            return;
        }

        // À la modification, la plantation provient du suivi chargé depuis la base.
        // À la création, l'identifiant transmis doit désigner une plantation existante.
        $plantationId = $existing
            ? (int) $existing['idPlantation']
            : (int) ($_GET['plantation'] ?? $_POST['idPlantation'] ?? 0);
        $plantation = $this->plantations->findForUser($plantationId, $userId);
        if (!$plantation) {
            $this->notFound();
            return;
        }

        $old = $this->formValues($existing ?? [
            'dateSuivi' => date('Y-m-d'), 'stade' => '', 'hauteurCm' => '', 'photo' => '', 'etat' => '', 'arrosage' => '',
            'observation' => '', 'diagnosticIA' => '',
        ]);
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->input(
                $_POST,
                (string) ($existing['diagnosticIA'] ?? ''),
                (string) ($existing['arrosage'] ?? ''),
                (string) ($existing['photo'] ?? '')
            );
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validate($old, $plantation, (string) ($existing['etat'] ?? ''), (string) ($existing['stade'] ?? ''), $id !== null);
                $photoUpload = $this->validatePhotoUpload($_FILES['photoFichier'] ?? null, $errors);
                if (!$errors) {
                    $newPhoto = $photoUpload ? $this->storeUploadedPhoto($photoUpload, $errors) : null;
                    if ($newPhoto !== null) {
                        $old['photo'] = $newPhoto;
                    }
                    $saved = false;
                    try {
                        $saved = !$errors && ($id
                            ? $this->suivis->updateById($id, $old, $plantationId, $userId)
                            : $this->suivis->create($old, $plantationId, $userId));
                    } finally {
                        if (!$saved && $newPhoto !== null) {
                            $this->removeNewPhoto($newPhoto);
                        }
                    }
                    if ($saved) {
                        $this->setFlash($id ? 'Votre suivi a été modifié avec succès 🌱' : 'Votre suivi a été enregistré avec succès 🌱');
                        $this->redirect($this->frontEntryPoint() . '?action=plantation_show&id=' . $plantationId);
                    }
                    if (!$errors) {
                        $errors[] = 'Le suivi n’a pas pu être enregistré.';
                    }
                }
            }
        }

        $this->render('suivi_form.php', [
            'old' => $old,
            'recordId' => $id,
            'errors' => $errors,
            'plantation' => $plantation,
            'csrfToken' => $this->csrfToken(),
            'editing' => $id !== null,
        ], ($id ? 'Modifier' : 'Ajouter') . ' un suivi | Taam Bledi');
    }

    public function delete(int $userId): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->setFlash('Suppression refusée : formulaire invalide ou expiré.');
            $this->redirect($this->frontEntryPoint() . '?action=plantations');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $suivi = $id ? $this->suivis->findForUser((int) $id, $userId) : null;
        if (!$suivi) {
            $this->notFound();
            return;
        }
        $this->suivis->deleteById((int) $id, $userId);
        $this->setFlash('Suivi supprimé.');
        $this->redirect($this->frontEntryPoint() . '?action=plantation_show&id=' . (int) $suivi['idPlantation']);
    }

    public function adminIndex(): void
    {
        $errors = [];
        $requestedPlantation = filter_var($_GET['plantation'] ?? null, FILTER_VALIDATE_INT);
        $old = $this->formValues([
            'idPlantation' => $requestedPlantation ? (string) $requestedPlantation : '',
            'dateSuivi' => date('Y-m-d'), 'stade' => '', 'hauteurCm' => '', 'photo' => '', 'etat' => '',
            'arrosage' => '', 'observation' => '', 'diagnosticIA' => '',
        ]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->input($_POST);
            $plantationId = filter_var($_POST['idPlantation'] ?? null, FILTER_VALIDATE_INT);
            $plantation = $plantationId ? $this->plantations->find((int) $plantationId) : null;
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } elseif (!$plantation) {
                $errors[] = 'Sélectionnez une plantation existante.';
            } else {
                $errors = $this->validate($old, $plantation);
                $photoUpload = $this->validatePhotoUpload($_FILES['photoFichier'] ?? null, $errors);
                if (!$errors) {
                    $newPhoto = $photoUpload ? $this->storeUploadedPhoto($photoUpload, $errors) : null;
                    if ($newPhoto !== null) {
                        $old['photo'] = $newPhoto;
                    }
                    $saved = false;
                    try {
                        $saved = !$errors && $this->suivis->create($old, (int) $plantationId);
                    } finally {
                        if (!$saved && $newPhoto !== null) {
                            $this->removeNewPhoto($newPhoto);
                        }
                    }
                    if ($saved) {
                        $this->setFlash('Votre suivi a été enregistré avec succès 🌱');
                        $this->redirect($this->adminEntryPoint() . '?action=admin_plantation_show&id=' . (int) $plantationId);
                    }
                    if (!$errors) {
                        $errors[] = 'Le suivi n’a pas pu être enregistré.';
                    }
                }
            }
        }
        $stats = $this->plantations->trackingSummaryAll();
        $stats['suivis'] = $this->suivis->countAll();
        $stats['culturesCatalogue'] = $this->plantations->countVarieties();
        $stats['mesuresHauteur'] = $this->suivis->countAllHeightMeasurements();
        $this->render('back/suivis.php', [
            'suivis' => $this->suivis->all(),
            'plantations' => $this->plantations->all(),
            'stats' => $stats,
            'errors' => $errors,
            'old' => $old,
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->takeFlash(),
        ], 'Gestion des suivis | Taam Bledi', 'suivis', true);
    }

    public function adminEdit(int $id): void
    {
        $existing = $this->suivis->find($id);
        if (!$existing) {
            $this->notFound(true);
            return;
        }
        $plantation = $this->plantations->find((int) $existing['idPlantation']);
        if (!$plantation) {
            $this->notFound(true);
            return;
        }
        $old = $this->formValues($existing + ['idPlantation' => (string) $existing['idPlantation']]);
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->input(
                $_POST,
                (string) ($existing['diagnosticIA'] ?? ''),
                (string) ($existing['arrosage'] ?? ''),
                (string) ($existing['photo'] ?? '')
            );
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validate($old, $plantation, (string) ($existing['etat'] ?? ''), (string) ($existing['stade'] ?? ''), true);
                $photoUpload = $this->validatePhotoUpload($_FILES['photoFichier'] ?? null, $errors);
                if (!$errors) {
                    $newPhoto = $photoUpload ? $this->storeUploadedPhoto($photoUpload, $errors) : null;
                    if ($newPhoto !== null) {
                        $old['photo'] = $newPhoto;
                    }
                    $saved = false;
                    try {
                        $saved = !$errors && $this->suivis->updateById($id, $old, (int) $existing['idPlantation']);
                    } finally {
                        if (!$saved && $newPhoto !== null) {
                            $this->removeNewPhoto($newPhoto);
                        }
                    }
                    if ($saved) {
                        $this->setFlash('Votre suivi a été modifié avec succès 🌱');
                        $this->redirect($this->adminEntryPoint() . '?action=admin_plantation_show&id=' . (int) $existing['idPlantation']);
                    }
                    if (!$errors) {
                        $errors[] = 'Le suivi n’a pas pu être modifié.';
                    }
                }
            }
        }
        $this->render('suivi_form.php', [
            'old' => $old, 'recordId' => $id, 'errors' => $errors,
            'plantation' => $plantation, 'csrfToken' => $this->csrfToken(),
            'editing' => true, 'adminMode' => true,
        ], 'Modifier un suivi | Administration', 'suivis', true);
    }

    public function adminUpdate(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $this->notFound(true);
            return;
        }
        $this->adminEdit((int) $id);
    }

    public function adminDelete(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->redirect($this->adminEntryPoint() . '?action=admin_suivis');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(404);
            $this->redirect($this->adminEntryPoint() . '?action=admin_suivis');
        }
        $this->suivis->deleteById((int) $id);
        $this->setFlash('Suivi supprimé.');
        $this->redirect($this->adminEntryPoint() . '?action=admin_suivis');
    }

    private function input(
        array $input,
        string $existingDiagnosis = '',
        string $existingWatering = '',
        string $existingPhoto = ''
    ): array
    {
        $keys = ['idPlantation', 'dateSuivi', 'stade', 'hauteurCm', 'arrosageChoix', 'quantiteEau', 'etat', 'observation'];
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = isset($input[$key]) && is_scalar($input[$key])
                ? trim((string) $input[$key])
                : '';
        }
        $data['arrosage'] = $existingWatering;
        if ($data['arrosageChoix'] === 'oui') {
            $data['arrosage'] = $data['quantiteEau'] === ''
                ? 'Oui'
                : 'Oui - ' . $data['quantiteEau'] . ' L';
        } elseif ($data['arrosageChoix'] === 'non') {
            $data['arrosage'] = 'Non';
        }
        $data['photo'] = $existingPhoto;
        $data['diagnosticIA'] = $existingDiagnosis;
        return $data;
    }

    private function formValues(array $data): array
    {
        $data['arrosageChoix'] = '';
        $data['quantiteEau'] = '';
        $watering = trim((string) ($data['arrosage'] ?? ''));
        if (preg_match('/^Oui(?:\s*-\s*(\d+(?:\.\d{1,2})?)\s*L)?$/u', $watering, $matches)) {
            $data['arrosageChoix'] = 'oui';
            $data['quantiteEau'] = $matches[1] ?? '';
        } elseif (strcasecmp($watering, 'Non') === 0) {
            $data['arrosageChoix'] = 'non';
        }
        return $data;
    }

    private function validate(
        array $data,
        array $plantation,
        string $existingState = '',
        string $existingStage = '',
        bool $editingExisting = false
    ): array
    {
        $errors = [];
        $date = DateTime::createFromFormat('!Y-m-d', $data['dateSuivi']);
        if (!$date || $date->format('Y-m-d') !== $data['dateSuivi'] || $data['dateSuivi'] > date('Y-m-d')) {
            $errors[] = 'La date du suivi doit être valide et ne peut pas être dans le futur.';
        } elseif ($data['dateSuivi'] < substr((string) $plantation['dateCreation'], 0, 10)) {
            $errors[] = 'La date du suivi doit être égale ou postérieure à la date de plantation.';
        }
        $allowedStates = ['Bon', 'Moyen', 'À surveiller'];
        if ($data['etat'] === '') {
            $errors[] = 'Choisissez un état valide : Bon, Moyen ou À surveiller.';
        } elseif (!in_array($data['etat'], $allowedStates, true) && ($existingState === '' || $data['etat'] !== $existingState)) {
            $errors[] = 'Choisissez un état valide : Bon, Moyen ou À surveiller.';
        }
        $allowedStages = ['Semis / Germination', 'Croissance', 'Floraison', 'Fructification', 'Récolte'];
        if (in_array($existingStage, ['Semis', 'Germination', 'Maturité'], true)) {
            $allowedStages[] = $existingStage;
        }
        if (!in_array($data['stade'], $allowedStages, true) && ($existingStage === '' || $data['stade'] !== $existingStage)) {
            $errors[] = 'Choisissez un stade de développement valide.';
        }
        if ($data['hauteurCm'] !== '' && (!preg_match('/^\d+(?:\.\d{1,2})?$/', $data['hauteurCm']) || (float) $data['hauteurCm'] <= 0 || (float) $data['hauteurCm'] > 9999.99)) {
            $errors[] = 'La hauteur doit être positive et ne pas dépasser 9 999,99 cm.';
        }
        $wateringChoice = $data['arrosageChoix'] ?? '';
        $waterAmount = $data['quantiteEau'] ?? '';
        if (!in_array($wateringChoice, ['', 'oui', 'non'], true)) {
            $errors[] = 'Choisissez Oui ou Non pour l’arrosage.';
        } elseif ($wateringChoice === '' && !$editingExisting) {
            $errors[] = 'Choisissez Oui ou Non pour l’arrosage.';
        }
        if ($waterAmount !== '' && (
            $wateringChoice !== 'oui' ||
            !preg_match('/^\d+(?:\.\d{1,2})?$/', $waterAmount) ||
            (float) $waterAmount <= 0 ||
            (float) $waterAmount > 9999.99
        )) {
            $errors[] = 'La quantité d’eau doit être positive et ne pas dépasser 9 999,99 litres.';
        }
        foreach (['photo' => 500, 'arrosage' => 100, 'observation' => 2000] as $key => $max) {
            if ($this->length($data[$key]) > $max) {
                $errors[] = 'Le champ ' . $key . ' dépasse la longueur maximale de ' . $max . ' caractères.';
            }
        }
        return $errors;
    }

    private function validatePhotoUpload(mixed $upload, array &$errors): ?array
    {
        if ($upload === null) {
            return null;
        }
        if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'])) {
            $errors[] = 'Le fichier photo transmis est invalide.';
            return null;
        }
        $uploadError = (int) $upload['error'];
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($uploadError !== UPLOAD_ERR_OK) {
            $errors[] = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La photo ne peut pas dépasser 5 Mo.'
                : 'La photo n’a pas pu être téléversée. Réessayez.';
            return null;
        }

        $temporaryPath = (string) $upload['tmp_name'];
        if (!is_uploaded_file($temporaryPath)) {
            $errors[] = 'Le fichier photo transmis est invalide.';
            return null;
        }
        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
            $errors[] = 'La photo doit peser au maximum 5 Mo.';
            return null;
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            $errors[] = 'Choisissez une image JPG, PNG ou WebP.';
            return null;
        }
        $imageInfo = @getimagesize($temporaryPath);
        if (
            $imageInfo === false ||
            ($imageInfo['mime'] ?? '') !== $mimeType ||
            (int) ($imageInfo[0] ?? 0) <= 0 ||
            (int) ($imageInfo[1] ?? 0) <= 0 ||
            (int) $imageInfo[0] * (int) $imageInfo[1] > 40000000
        ) {
            $errors[] = 'Le fichier choisi n’est pas une image valide ou ses dimensions sont trop grandes.';
            return null;
        }
        return ['temporaryPath' => $temporaryPath, 'extension' => $extensions[$mimeType]];
    }

    private function storeUploadedPhoto(array $upload, array &$errors): ?string
    {
        $directory = __DIR__ . '/../uploads/plantation_suivi';
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            $errors[] = 'Le dossier des photos ne peut pas être créé.';
            return null;
        }
        if (!is_writable($directory)) {
            $errors[] = 'Le dossier des photos ne permet pas l’enregistrement.';
            return null;
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
        if (!move_uploaded_file($upload['temporaryPath'], $directory . DIRECTORY_SEPARATOR . $fileName)) {
            $errors[] = 'La photo n’a pas pu être enregistrée sur le serveur.';
            return null;
        }
        return 'uploads/plantation_suivi/' . $fileName;
    }

    private function removeNewPhoto(string $photo): void
    {
        if (!preg_match('#^uploads/plantation_suivi/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $photo)) {
            return;
        }
        $path = __DIR__ . '/../' . $photo;
        if (is_file($path) && !unlink($path)) {
            error_log('Unable to remove a newly uploaded plantation follow-up photo after a failed save.');
        }
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    private function validCsrf(mixed $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function setFlash(string $message): void
    {
        $_SESSION['plantation_flash'] = $message;
    }

    private function takeFlash(): ?string
    {
        $message = $_SESSION['plantation_flash'] ?? null;
        unset($_SESSION['plantation_flash']);
        return is_string($message) ? $message : null;
    }

    private function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }

    private function frontEntryPoint(): string
    {
        return $this->demoMode ? 'plantation-demo.php' : 'plantations.php';
    }

    private function adminEntryPoint(): string
    {
        return $this->demoMode ? 'plantation-demo-backoffice.php' : 'plantations.php';
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not_found.php', [], 'Introuvable | Taam Bledi');
    }

    private function render(string $view, array $data, string $title, string $activePage = 'dashboard', bool $admin = false): void
    {
        $data['entryPoint'] = $admin ? $this->adminEntryPoint() : $this->frontEntryPoint();
        $data['adminMode'] = $admin;
        $data['moduleAssetPrefix'] = $this->demoMode
            ? 'View/FrontOffice/assets/'
            : ($admin ? '../FrontOffice/assets/' : 'assets/');
        $data['photoBasePath'] = $this->demoMode ? './' : '../../';
        $data['frontAssetPath'] = $this->demoMode ? 'View/FrontOffice/assets/' : 'assets/';
        $data['frontPagePath'] = $this->demoMode ? 'View/FrontOffice/' : '';
        $data['backOfficeAssetPath'] = $this->demoMode ? 'View/BackOffice/' : '';
        $data['backOfficePagePath'] = $this->demoMode ? 'View/BackOffice/' : '';
        $data['frontOfficePagePath'] = $this->demoMode ? 'View/FrontOffice/' : '../FrontOffice/';
        $data['backOfficeHomeUrl'] = $this->demoMode
            ? $this->adminEntryPoint() . '?action=admin_plantations'
            : 'dashboard.php';
        $data['displayName'] = $this->demoMode ? 'Administration' : null;
        $data['moduleAssets'] = true;
        extract($data, EXTR_SKIP);
        $viewDirectory = $admin ? 'View/BackOffice/PlantationSuivi' : 'View/FrontOffice/PlantationSuivi';
        ob_start();
        require __DIR__ . '/../' . $viewDirectory . '/' . basename($view);
        $content = (string) ob_get_clean();

        if ($admin) {
            require __DIR__ . '/../View/BackOffice/base.php';
            return;
        }

        require __DIR__ . '/../View/FrontOffice/base.php';
    }
}
