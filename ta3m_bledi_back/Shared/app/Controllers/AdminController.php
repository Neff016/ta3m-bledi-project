<?php
declare(strict_types=1);

class AdminController extends Controller
{
    public function dashboard(): void
    {
        require_admin();
        $stats = (new Workshop())->stats();
        $charts = (new Workshop())->dashboardCharts();
        $registrations = (new Registration())->all();
        $workshops = array_values(array_filter((new Workshop())->all(false), static fn($w) => $w['status'] === 'active' && $w['workshop_date'] >= date('Y-m-d')));
        $this->render('admin/dashboard', ['stats' => $stats, 'charts' => $charts, 'recentRegistrations' => array_slice($registrations, 0, 6), 'workshops' => array_slice($workshops, 0, 6)], 'Administration');
    }

    public function workshops(): void
    {
        require_admin();
        $workshops = (new Workshop())->all(false);
        $this->render('admin/ateliers', ['workshops' => $workshops], 'Gestion des ateliers');
    }

    public function calendar(): void
    {
        require_admin();
        $this->render('admin/calendrier', ['events' => (new Workshop())->calendarEvents(false)], 'Calendrier des ateliers');
    }

    public function saveWorkshop(): void
    {
        require_admin();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $date = (string) ($_POST['workshop_date'] ?? '');
        $time = (string) ($_POST['start_time'] ?? '09:00');
        $duration = filter_var($_POST['duration'] ?? 60, FILTER_VALIDATE_INT);
        $capacity = filter_var($_POST['capacity'] ?? 0, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? 'active');
        $data = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'category' => trim((string) ($_POST['category'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'workshop_date' => $date,
            'start_time' => $time,
            'duration' => $duration ?: 0,
            'location' => trim((string) ($_POST['location'] ?? '')),
            'capacity' => $capacity ?: 0,
            'trainer' => trim((string) ($_POST['trainer'] ?? '')),
            'image' => null,
            'icon' => trim((string) ($_POST['icon'] ?? '🌱')) ?: '🌱',
            'status' => in_array($status, ['active', 'draft', 'cancelled'], true) ? $status : 'draft',
        ];
        if ($data['title'] === '' || $data['category'] === '' || $data['description'] === '' || $data['location'] === '' ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) ||
            !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time) || $data['duration'] < 1 || $data['capacity'] < 1) {
            flash('error', 'Vérifie les champs obligatoires, la date, l’heure, la durée et la capacité.');
            redirect('index.php?page=admin-ateliers');
        }

        $model = new Workshop();
        $existingWorkshop = null;
        if ($id > 0) {
            $existingWorkshop = $model->find($id);
            if (!$existingWorkshop) {
                flash('error', 'Atelier introuvable.');
                redirect('index.php?page=admin-ateliers');
            }
            $data['image'] = $existingWorkshop['image'] ?? null;
        }

        if (!empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                flash('error', 'Le transfert de l’image a échoué. Réessaie avec un fichier JPEG, PNG ou WebP de 5 Mo maximum.');
                redirect('index.php?page=admin-ateliers');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'] ?? '');
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (($file['size'] ?? 0) > 5 * 1024 * 1024 || !isset($extensions[$mime])) {
                flash('error', 'Image refusée : formats JPEG, PNG ou WebP, 5 Mo maximum.');
                redirect('index.php?page=admin-ateliers');
            }
            $directory = dirname(__DIR__, 3) . '/public/uploads';
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                flash('error', 'Le dossier de stockage des images est indisponible.');
                redirect('index.php?page=admin-ateliers');
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
                flash('error', 'Impossible de stocker cette image.');
                redirect('index.php?page=admin-ateliers');
            }
            $data['image'] = $filename;
        }

        try {
            if ($id > 0) { $model->update($id, $data); flash('success', 'Atelier modifié.'); }
            else { $model->create($data); flash('success', 'Atelier ajouté.'); }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?page=admin-ateliers');
    }

    public function deleteWorkshop(): void
    {
        require_admin();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) { (new Workshop())->delete($id); flash('success', 'Atelier supprimé avec ses inscriptions associées.'); }
        redirect('index.php?page=admin-ateliers');
    }

    public function registrations(): void
    {
        require_admin();
        $filters = [
            'workshop_id' => max(0, (int) ($_GET['workshop_id'] ?? 0)),
            'status' => (string) ($_GET['status'] ?? ''),
            'search' => trim((string) ($_GET['q'] ?? '')),
            'from' => (string) ($_GET['from'] ?? ''),
            'to' => (string) ($_GET['to'] ?? ''),
        ];
        $this->render('admin/inscriptions', [
            'registrations' => (new Registration())->all($filters['workshop_id'], $filters['status'], $filters['search'], $filters['from'], $filters['to']),
            'workshops' => (new Workshop())->all(false), 'filters' => $filters,
        ], 'Gestion des inscriptions');
    }

    public function exportRegistrations(): void
    {
        require_admin();
        $rows = (new Registration())->all(max(0, (int) ($_GET['workshop_id'] ?? 0)), (string) ($_GET['status'] ?? ''), trim((string) ($_GET['q'] ?? '')), (string) ($_GET['from'] ?? ''), (string) ($_GET['to'] ?? ''));
        $title = 'Tous les ateliers';
        $workshopId = (int) ($_GET['workshop_id'] ?? 0);
        if ($workshopId > 0) {
            $workshop = (new Workshop())->find($workshopId);
            if (!$workshop) { flash('error', 'Atelier introuvable.'); redirect('index.php?page=admin-inscriptions'); }
            $title = $workshop['title'];
        }
        (new RegistrationPdf($title))->download($rows);
    }

    public function updateRegistrationStatus(): void
    {
        require_admin();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'registration_id', FILTER_VALIDATE_INT);
        try {
            if (!$id || $id < 1) throw new InvalidArgumentException('Inscription invalide.');
            (new Registration())->updateStatus($id, (string) ($_POST['status'] ?? ''));
            flash('success', 'Statut de l’inscription mis à jour.');
        } catch (Throwable $e) { flash('error', $e->getMessage()); }
        redirect('index.php?page=admin-inscriptions');
    }

    public function deleteRegistration(): void
    {
        require_admin();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'registration_id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) { (new Registration())->cancel($id); flash('success', 'Inscription annulée. Elle reste conservée dans le registre.'); }
        redirect('index.php?page=admin-inscriptions');
    }
}
