<?php
require_once __DIR__ . '/AdminController.php';
require_once __DIR__ . '/../Model/Feedback.php';

// Back-office: read and delete the suggestions / tips sent from the public site
class FeedbackController extends AdminController
{
    public function index(): void
    {
        $this->requireLogin();
        $this->renderAdmin('feedback', 'feedback', 'Suggestions', ['rows' => Feedback::all()]);
    }

    public function delete(): void
    {
        $this->requireLogin();
        $this->requirePost('feedback');
        Feedback::delete((int)($_POST['id'] ?? 0));
        $this->flash('Message supprimé.');
        $this->redirect('feedback');
    }
}
