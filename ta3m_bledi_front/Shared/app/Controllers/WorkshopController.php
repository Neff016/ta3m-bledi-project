<?php
declare(strict_types=1);

class WorkshopController extends Controller
{
    public function index(): void
    {
        $workshops = (new Workshop())->all(true);
        $this->render('ateliers', ['workshops' => $workshops], 'Ta3m Bledi | Ateliers');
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
