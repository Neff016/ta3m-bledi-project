<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Controllers\Controller;

final class ErrorController extends Controller
{
    public function notFound(): void
    {
        http_response_code(404);
        $this->render('FrontOffice', 'erreur', [
            'title' => t('error.404_title'), 'currentPage' => '',
            'code' => 404, 'message' => t('error.404_text'),
        ]);
    }

    public function forbidden(): void
    {
        http_response_code(403);
        $this->render('FrontOffice', 'erreur', [
            'title' => t('error.403_title'), 'currentPage' => '',
            'code' => 403, 'message' => t('error.403_text'),
        ]);
    }
}
