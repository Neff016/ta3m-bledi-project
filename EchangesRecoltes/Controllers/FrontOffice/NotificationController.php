<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Controllers\Auth;
use Controllers\Controller;
use Controllers\NotificationCRUD;
use Models\Notification;

final class NotificationController extends Controller
{
    private const PAR_PAGE = 10;

    private NotificationCRUD $notifications;

    public function __construct()
    {
        $this->notifications = new NotificationCRUD();
    }

    /** Page « Mes notifications » (paginée, les plus récentes d'abord). */
    public function index(): void
    {
        Auth::require();
        $result = $this->notifications->findByUser(Auth::id(), get_page(), self::PAR_PAGE);
        $this->render('FrontOffice', 'notifications', [
            'title'       => t('notif.title'),
            'currentPage' => 'notifications',
            'result'      => $result,
            'nonLues'     => $this->notifications->countUnread(Auth::id()),
        ]);
    }

    /** Ouvre une notification (POST + CSRF). Celle d'un autre membre donne une 404, sans révéler qu'elle existe. */
    public function open(): void
    {
        $this->requirePost();
        Auth::require();

        $notification = $this->notifications->findForUser($this->id($_POST), Auth::id()) ?? $this->abort404();
        $this->notifications->markRead($notification->getIdNotification(), Auth::id());

        [$page, $params] = $this->cible($notification);
        redirect($page, $params);
    }

    /** « Tout marquer comme lu ». */
    public function readAll(): void
    {
        $this->requirePost();
        Auth::require();

        $n = $this->notifications->markAllRead(Auth::id());
        flash('success', t($n > 0 ? 'notif.all_read' : 'notif.none_unread'));
        redirect('notifications');
    }

    /** JSON pour la cloche : { "nonLues": n }, appelé toutes les 30 s. Visiteur : 401 en JSON. */
    public function count(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['erreur' => t('error.not_connected')]);
            return;
        }
        $idUtilisateur = Auth::id();
        // Session libérée tout de suite pour ne pas bloquer les autres onglets.
        session_write_close();

        echo json_encode(['nonLues' => $this->notifications->countUnread($idUtilisateur)]);
    }

    /**
     * Page à ouvrir, déduite du type et des identifiants ; elle revérifie elle-même les droits.
     * @return array{0: string, 1: array<string, int>}
     */
    private function cible(Notification $n): array
    {
        return match ($n->getType()) {
            'nouveau_message' => ['conversation', ['id' => (int) $n->getIdConversation()]],
            default           => ['annonce', ['id' => $n->getIdAnnonce()]],
        };
    }
}
