<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Model/Ville.php';
require_once __DIR__ . '/../Model/Projection.php';
require_once __DIR__ . '/../Model/Feedback.php';

// Public "extra" pages: interactive map, crop discovery, missions, profile,
// Then/Now/2050 comparison, and the feedback endpoint.
// Everything about points, badges and favorites lives in the visitor's browser
// (assets/js/taam-app.js): there is no visitor account in this module.
class ExploreController extends Controller
{
    private function show(string $view, string $key, array $extra = []): void
    {
        $this->render('FrontOffice', 'features/' . $view, $extra + [
            'pageTitle'   => 'Tunisie2050',
            'titleKey'    => 'page.' . $key,
            'currentPage' => $key,
        ]);
    }

    public function carte(): void
    {
        $this->show('carte', 'carte', ['useMap' => true, 'pageScript' => 'carte']);
    }

    public function decouvrir(): void
    {
        $this->show('decouvrir', 'decouvrir', ['pageScript' => 'decouvrir']);
    }

    public function missions(): void
    {
        $this->show('missions', 'missions', ['pageScript' => 'missions']);
    }

    public function profil(): void
    {
        $this->show('profil', 'profil', ['pageScript' => 'profil']);
    }

    public function comparer(): void
    {
        $series = [];
        foreach (Ville::findAll() as $v) {
            $ps = Projection::findByVille($v->idVille);
            if (!$ps) {
                continue;
            }
            $series[] = [
                'id'   => $v->idVille,
                'nom'  => $v->nom,
                'rows' => array_map(fn(Projection $p) => [
                    'annee'    => $p->annee,
                    'temp'     => $p->temperatureMoy,
                    'pluie'    => $p->pluviometrie,
                    'stress'   => $p->stressHydrique,
                    'cultures' => $p->cultures(),
                ], $ps),
            ];
        }
        $this->show('comparer', 'comparer', [
            'useChart'   => true,
            'pageScript' => 'comparer',
            'series'     => $series,
            'regionId'   => (int)($_GET['id'] ?? 0),
        ]);
    }

    // POST index.php?page=feedback-send  (AJAX, answers JSON)
    public function feedback(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => 'method'], 405);
            return;
        }
        if (!csrf_valid()) {
            $this->json(['error' => 'csrf'], 419);
            return;
        }
        // Honeypot: real visitors never fill this hidden field
        if (trim((string)($_POST['website'] ?? '')) !== '') {
            $this->json(['ok' => true]);
            return;
        }
        // Rate limit: one message every 15 s, 20 per session
        $now = time();
        if (($now - (int)($_SESSION['fb_last'] ?? 0)) < 15 || (int)($_SESSION['fb_count'] ?? 0) >= 20) {
            $this->json(['error' => 'rate'], 429);
            return;
        }

        $type    = (string)($_POST['type'] ?? 'suggestion');
        $message = trim((string)($_POST['message'] ?? ''));
        $email   = trim((string)($_POST['email'] ?? ''));
        $lang    = in_array($_POST['lang'] ?? '', TAAM_LANGS, true) ? $_POST['lang'] : 'fr';

        $errors = [];
        if (!in_array($type, Feedback::TYPES, true)) {
            $errors[] = 'type';
        }
        $len = mb_strlen($message);
        if ($len < 10 || $len > 1000) {
            $errors[] = 'message';
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
            $errors[] = 'email';
        }
        if ($errors) {
            $this->json(['error' => 'validation', 'fields' => $errors], 422);
            return;
        }

        Feedback::add($type, $message, $email, $lang);
        $_SESSION['fb_last']  = $now;
        $_SESSION['fb_count'] = (int)($_SESSION['fb_count'] ?? 0) + 1;
        $this->json(['ok' => true]);
    }
}
