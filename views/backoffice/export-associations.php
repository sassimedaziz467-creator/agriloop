<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser || ($currentUser['role'] ?? '') !== 'administrateur') {
    http_response_code(403);
    exit('Acces reserve aux administrateurs.');
}

require_once __DIR__ . '/../../controller/AssociationController.php';
require_once __DIR__ . '/../../controller/EntityPdfExporter.php';

$controller = new AssociationController(Association::createWithDatabase());
$filters = $controller->normalizeFilters($_GET);
$associations = $controller->index($filters);
$stats = $controller->statistics($filters);
$rows = array_map(static function (array $association): array {
    $association['besoin_total_kg'] = number_format((float) $association['besoin_total_kg'], 1, ',', ' ');
    $association['capacite_kg'] = number_format((float) $association['capacite_kg'], 1, ',', ' ');
    return $association;
}, $associations);
$pdf = (new EntityPdfExporter())->export(
    'RAPPORT DES ASSOCIATIONS',
    $filters,
    [
        (int) ($stats['total'] ?? 0) . ' associations, '
            . (int) ($stats['actives'] ?? 0) . ' actives, '
            . (int) ($stats['en_attente'] ?? 0) . ' en attente.',
        number_format((float) ($stats['besoin_total_kg'] ?? 0), 1, ',', ' ')
            . ' kg de besoins produits et '
            . number_format((float) ($stats['capacite_totale_kg'] ?? 0), 1, ',', ' ')
            . ' kg de capacite totale.',
    ],
    [
        ['label' => 'ID', 'key' => 'id', 'width' => 5],
        ['label' => 'Association', 'key' => 'nom', 'width' => 21],
        ['label' => 'Ville', 'key' => 'ville', 'width' => 12],
        ['label' => 'Produits demandes', 'key' => 'produits_demandes', 'width' => 25],
        ['label' => 'Besoin kg', 'key' => 'besoin_total_kg', 'width' => 10],
        ['label' => 'Capacite kg', 'key' => 'capacite_kg', 'width' => 10],
        ['label' => 'Statut', 'key' => 'statut', 'width' => 11],
    ],
    $rows
);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="agriloop-rapport-associations-' . date('Y-m-d') . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
