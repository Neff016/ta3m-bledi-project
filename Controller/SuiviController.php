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

    public function __construct()
    {
        $this->plantations = new PlantationModel();
        $this->suivis = new SuiviModel();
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

        $old = $existing ?? [
            'dateSuivi' => date('Y-m-d'), 'photo' => '', 'etat' => '', 'arrosage' => '',
            'observation' => '', 'diagnosticIA' => '',
        ];
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->input($_POST, (string) ($existing['diagnosticIA'] ?? ''));
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validate($old, $plantation, (string) ($existing['etat'] ?? ''));
                if (!$errors) {
                    $saved = $id
                        ? $this->suivis->updateById($id, $old, $plantationId, $userId)
                        : $this->suivis->create($old, $plantationId, $userId);
                    if ($saved) {
                        $this->setFlash($id ? 'Suivi modifié.' : 'Suivi ajouté.');
                        $this->redirect($this->frontEntryPoint() . '?action=plantation_show&id=' . $plantationId);
                    }
                    $errors[] = 'Le suivi n’a pas pu être enregistré.';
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
        $old = [
            'idPlantation' => $requestedPlantation ? (string) $requestedPlantation : '',
            'dateSuivi' => date('Y-m-d'), 'photo' => '', 'etat' => '',
            'arrosage' => '', 'observation' => '', 'diagnosticIA' => '',
        ];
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
                if (!$errors && $this->suivis->create($old, (int) $plantationId)) {
                    $this->setFlash('Suivi ajouté.');
                    $this->redirect($this->adminEntryPoint() . '?action=admin_suivis');
                }
                if (!$errors) {
                    $errors[] = 'Le suivi n’a pas pu être enregistré.';
                }
            }
        }
        $stats = $this->plantations->trackingSummaryAll();
        $stats['suivis'] = $this->suivis->countAll();
        $stats['culturesCatalogue'] = $this->plantations->countVarieties();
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
        $old = $existing + ['idPlantation' => (string) $existing['idPlantation']];
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->input($_POST, (string) ($existing['diagnosticIA'] ?? ''));
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validate($old, $plantation, (string) ($existing['etat'] ?? ''));
                if (!$errors && $this->suivis->updateById($id, $old, (int) $existing['idPlantation'])) {
                    $this->setFlash('Suivi modifié.');
                    $this->redirect($this->adminEntryPoint() . '?action=admin_suivis');
                }
                if (!$errors) {
                    $errors[] = 'Le suivi n’a pas pu être modifié.';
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

    private function input(array $input, string $existingDiagnosis = ''): array
    {
        $keys = ['idPlantation', 'dateSuivi', 'photo', 'etat', 'arrosage', 'observation'];
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = isset($input[$key]) && is_scalar($input[$key])
                ? trim((string) $input[$key])
                : '';
        }
        $data['diagnosticIA'] = $existingDiagnosis;
        return $data;
    }

    private function validate(array $data, array $plantation, string $existingState = ''): array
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
        foreach (['photo' => 500, 'arrosage' => 100, 'observation' => 2000] as $key => $max) {
            if ($this->length($data[$key]) > $max) {
                $errors[] = 'Le champ ' . $key . ' dépasse la longueur maximale de ' . $max . ' caractères.';
            }
        }
        return $errors;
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
        return defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true
            ? 'plantation-demo.php'
            : 'index.php';
    }

    private function adminEntryPoint(): string
    {
        return defined('PLANTATION_DEMO_ADMIN_MODE') && PLANTATION_DEMO_ADMIN_MODE === true
            ? 'plantation-demo-backoffice.php'
            : 'index.php';
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not_found.php', [], 'Introuvable | Taam Bledi');
    }

    private function render(string $view, array $data, string $title, string $activePage = 'dashboard', bool $admin = false): void
    {
        $demoMode = !$admin && defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true;
        $demoAdminMode = $admin && defined('PLANTATION_DEMO_ADMIN_MODE') && PLANTATION_DEMO_ADMIN_MODE === true;
        $data['entryPoint'] = $demoAdminMode
            ? 'plantation-demo-backoffice.php'
            : ($demoMode ? 'plantation-demo.php' : 'index.php');
        extract($data, EXTR_SKIP);
        $viewDirectory = $admin ? 'View/BackOffice/PlantationSuivi' : 'View/FrontOffice/PlantationSuivi';
        ob_start();
        require __DIR__ . '/../' . $viewDirectory . '/' . basename($view);
        $content = (string) ob_get_clean();

        if ($admin) {
            if ($demoAdminMode) {
                require __DIR__ . '/../View/BackOffice/PlantationSuivi/demo_base.php';
                return;
            }
            require __DIR__ . '/../View/BackOffice/base.php';
            return;
        }

        if ($demoMode) {
            require __DIR__ . '/../View/FrontOffice/PlantationSuivi/demo_base.php';
            return;
        }

        require __DIR__ . '/../View/FrontOffice/base.php';
    }
}
