<?php
// Adresse /View/BackOffice/ : renvoie vers le tableau de bord (réservé aux administrateurs)
require_once __DIR__ . '/../../Controller/AuthGuard.php';
requireAdmin();
header('Location: dashboard.php');
exit;
