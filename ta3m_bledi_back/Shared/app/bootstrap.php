<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Controller.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/Workshop.php';
require_once __DIR__ . '/Models/Registration.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';
require_once __DIR__ . '/Core/RegistrationPdf.php';
require_once __DIR__ . '/Controllers/WorkshopController.php';
require_once __DIR__ . '/Controllers/RegistrationController.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/AdminController.php';
