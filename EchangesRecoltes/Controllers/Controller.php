<?php
declare(strict_types=1);

namespace Controllers;

use Controllers\FrontOffice\ErrorController;

abstract class Controller
{
    protected function render(string $office, string $view, array $vars = []): void
    {
        // Données communes à toutes les pages.
        $vars += [
            'user' => current_user(), 'currentPage' => '', 'flashes' => consume_flashes(),
            'lang' => lang(), 'dir' => lang_dir(), 'langLinks' => lang_links(),
        ];
        if ($office === 'FrontOffice') {
            $vars += [
                'jsTexts'   => lang_js(),
                'devLogin'  => (bool) config('dev_login'),
                'nonLues'   => Auth::check() ? (new NotificationCRUD())->countUnread(Auth::id()) : 0,
                'msgNonLus' => Auth::check() ? (new ConversationCRUD())->countUnread(Auth::id()) : 0,
            ];
        }
        if ($office === 'BackOffice') {
            $vars += [
                'parents'     => [],   // pages intermédiaires du fil d'Ariane : [['label' => …, 'url' => …], …]
                'nbSignalees' => (new AnnonceCRUD())->countReported(),
                'nbEnAttente' => (new PropositionCRUD())->countPending(),
            ];
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/' . $office . '/pages/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/' . $office . '/layout.php';
    }

    /** HTML d'une vue PDF (Views/<office>/pdf/<view>.php), sans le layout du site. */
    protected function capture(string $office, string $view, array $vars = []): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/' . $office . '/pdf/' . $view . '.php';
        return (string) ob_get_clean();
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function requirePost(): void
    {
        if (!$this->isPost()) {
            http_response_code(405);
            exit(e(t('error.method')));
        }
        verify_csrf();
    }

    protected function abort404(): never
    {
        (new ErrorController())->notFound();
        exit;
    }

    protected function abort403(): never
    {
        (new ErrorController())->forbidden();
        exit;
    }

    protected function id(array $source, string $key = 'id'): int
    {
        $value = $source[$key] ?? null;

        // Chiffres uniquement : refuse les tableaux (id[]=5), les négatifs, « 5abc » et la chaîne vide.
        if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10) {
            return 0;
        }

        return (int) $value;
    }
}
