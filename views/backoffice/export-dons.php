<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser || ($currentUser['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

require_once __DIR__ . '/../../controller/DonController.php';
require_once __DIR__ . '/../../controller/DonPdfExporter.php';

$controller = new DonController(Don::createWithDatabase());
$filters = $controller->normalizeFilters($_GET);
$donations = $controller->index($filters);
$stats = $controller->stats($filters);
$pdf = (new DonPdfExporter())->export($donations, $stats, $filters);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="agriloop-rapport-dons-' . date('Y-m-d') . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
