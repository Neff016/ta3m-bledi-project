<?php
declare(strict_types=1);

class WorkshopController extends Controller
{
    public function index(): void
    {
        $workshops = (new Workshop())->publicCatalog();
        $recommendations = is_logged_in() && !is_admin() ? (new Workshop())->recommendations((int) current_user()['id']) : [];
        $this->render('ateliers', ['workshops' => $workshops, 'recommendations' => $recommendations], 'Ta3m Bledi | Ateliers');
    }

    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $workshop = $id ? (new Workshop())->findAvailable($id) : null;
        if (!$workshop) {
            http_response_code(404);
            $this->render('404', [], 'Atelier introuvable');
            return;
        }
        $this->render('atelier-detail', ['workshop' => $workshop, 'isPast' => $workshop['workshop_date'] < date('Y-m-d')], $workshop['title']);
    }

    public function calendar(): void
    {
        $registeredIds = [];
        if (is_logged_in() && !is_admin()) {
            $registeredIds = array_map('intval', array_column((new Registration())->forUser((int) current_user()['id']), 'id'));
        }
        $events = (new Workshop())->calendarEvents(true, $registeredIds);
        $viewer = is_admin() ? 'admin' : (is_logged_in() ? 'user' : 'guest');
        $this->render('calendrier', ['events' => $events, 'viewer' => $viewer], 'Ta3m Bledi | Calendrier des ateliers');
    }

    public function notFound(): void
    {
        $this->render('404', [], 'Page introuvable');
    }
}
