<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser) {
    header('Location: login.php');
    exit;
}
if (($currentUser['role'] ?? '') !== 'agriculteur') {
    http_response_code(403);
    exit('Acces reserve aux agriculteurs.');
}

require_once __DIR__ . '/../../controller/DonController.php';
require_once __DIR__ . '/../../controller/DonPdfExporter.php';

$controller = new DonController(Don::createWithDatabase());
$filters = $controller->normalizeFilters($_GET);
$overview = $controller->farmerOverview((int) $currentUser['id'], $filters);
$donations = $overview['history'];
$stats = $overview['stats'];
$pdf = (new DonPdfExporter())->export($donations, $stats, $filters);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="agriloop-mes-dons-' . date('Y-m-d') . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
