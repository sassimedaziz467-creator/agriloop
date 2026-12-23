<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser || ($currentUser['role'] ?? '') !== 'administrateur') {
    http_response_code(403);
    exit('Acces reserve aux administrateurs.');
}

require_once __DIR__ . '/../../controller/UtilisateurController.php';
require_once __DIR__ . '/../../controller/EntityPdfExporter.php';

$controller = new UtilisateurController(Utilisateur::createWithDatabase());
$filters = $controller->normalizeFilters($_GET);
$users = $controller->all($filters);
$stats = $controller->statistics($filters);
$rows = array_map(static function (array $user): array {
    $user['nom_complet'] = trim($user['prenom'] . ' ' . $user['nom']);
    $user['etat'] = (int) $user['actif'] === 1 ? 'Actif' : 'Desactive';
    return $user;
}, $users);
$pdf = (new EntityPdfExporter())->export(
    'RAPPORT DES UTILISATEURS',
    $filters,
    [
        (int) ($stats['total'] ?? 0) . ' utilisateurs, '
            . (int) ($stats['actifs'] ?? 0) . ' actifs et '
            . (int) ($stats['inactifs'] ?? 0) . ' desactives.',
        (int) ($stats['agriculteurs'] ?? 0) . ' agriculteurs, '
            . (int) ($stats['acheteurs'] ?? 0) . ' acheteurs, '
            . (int) ($stats['administrateurs'] ?? 0) . ' administrateurs.',
    ],
    [
        ['label' => 'ID', 'key' => 'id', 'width' => 5],
        ['label' => 'Utilisateur', 'key' => 'nom_complet', 'width' => 23],
        ['label' => 'Email', 'key' => 'email', 'width' => 30],
        ['label' => 'Ville', 'key' => 'ville', 'width' => 15],
        ['label' => 'Role', 'key' => 'role', 'width' => 16],
        ['label' => 'Etat', 'key' => 'etat', 'width' => 10],
    ],
    $rows
);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="agriloop-rapport-utilisateurs-' . date('Y-m-d') . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
