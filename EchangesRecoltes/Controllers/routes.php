<?php
declare(strict_types=1);

use Controllers\BackOffice;
use Controllers\FrontOffice;

return [
    // ---- Front Office
    'annonces'             => [FrontOffice\AnnonceController::class, 'index'],
    'annonce'              => [FrontOffice\AnnonceController::class, 'show'],
    'carte'                => [FrontOffice\AnnonceController::class, 'carte'],
    'annonce-pdf'          => [FrontOffice\AnnonceController::class, 'pdf'],
    'annonce-create'       => [FrontOffice\AnnonceController::class, 'create'],
    'annonce-edit'         => [FrontOffice\AnnonceController::class, 'edit'],
    'annonce-delete'       => [FrontOffice\AnnonceController::class, 'delete'],
    'annonce-report'       => [FrontOffice\AnnonceController::class, 'report'],
    'mes-annonces'         => [FrontOffice\AnnonceController::class, 'mine'],
    'mes-annonces-csv'     => [FrontOffice\AnnonceController::class, 'mineCsv'],

    'proposition-create'   => [FrontOffice\PropositionController::class, 'create'],
    'proposition-answer'   => [FrontOffice\PropositionController::class, 'answer'],
    'proposition-cancel'   => [FrontOffice\PropositionController::class, 'cancel'],
    'mes-propositions'     => [FrontOffice\PropositionController::class, 'mine'],

    'notifications'        => [FrontOffice\NotificationController::class, 'index'],
    'notification-open'    => [FrontOffice\NotificationController::class, 'open'],
    'notifications-read'   => [FrontOffice\NotificationController::class, 'readAll'],
    'notifications-count'  => [FrontOffice\NotificationController::class, 'count'],

    'messages'             => [FrontOffice\ConversationController::class, 'index'],
    'conversation'         => [FrontOffice\ConversationController::class, 'show'],
    'conversation-contact' => [FrontOffice\ConversationController::class, 'contact'],
    'message-send'         => [FrontOffice\ConversationController::class, 'send'],

    'dev-login'            => [FrontOffice\AuthController::class, 'devLogin'],
    'logout'               => [FrontOffice\AuthController::class, 'logout'],

    // ---- Back Office (administrateur)
    'admin'                => [BackOffice\DashboardController::class, 'index'],
    'admin-annonces'       => [BackOffice\AnnonceController::class, 'index'],
    'admin-annonces-csv'   => [BackOffice\AnnonceController::class, 'csv'],
    'admin-annonces-pdf'   => [BackOffice\AnnonceController::class, 'pdf'],
    'admin-annonces-bulk'  => [BackOffice\AnnonceController::class, 'bulk'],
    'admin-annonce'        => [BackOffice\AnnonceController::class, 'show'],
    'admin-annonce-status' => [BackOffice\AnnonceController::class, 'status'],
    'admin-annonce-delete' => [BackOffice\AnnonceController::class, 'delete'],
    'admin-propositions'   => [BackOffice\PropositionController::class, 'index'],
    'admin-signalements'   => [BackOffice\SignalementController::class, 'index'],
    'admin-membres'        => [BackOffice\MembreController::class, 'index'],
    'admin-membre'         => [BackOffice\MembreController::class, 'show'],
];
