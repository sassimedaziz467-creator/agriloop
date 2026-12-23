<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/Database.php';

header('Cache-Control: no-store, private');

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

$pdo = Database::getConnexion();
$adminId = (int) ($_SESSION['user']['id'] ?? 0);
$adminStmt = $pdo->prepare(
    "SELECT 1 FROM utilisateur
     WHERE id = :id AND role = 'administrateur' AND actif = 1"
);
$adminStmt->execute(['id' => $adminId]);
if (!$adminStmt->fetchColumn()) {
    header('Location: ../frontoffice/login.php');
    exit;
}

$userIdInput = $_GET['user_id'] ?? null;
$userId = is_string($userIdInput) || is_int($userIdInput)
    ? filter_var($userIdInput, FILTER_VALIDATE_INT)
    : false;
if ($userId === false || $userId === null || $userId <= 0) {
    http_response_code(400);
    exit('Utilisateur invalide.');
}

$userStmt = $pdo->prepare(
    'SELECT nom, prenom, email, telephone, ville, role, actif
     FROM utilisateur
     WHERE id = :id'
);
$userStmt->execute(['id' => $userId]);
$user = $userStmt->fetch();
if (!$user) {
    http_response_code(404);
    exit('Utilisateur introuvable.');
}

function eUserSheet(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$fullName = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$roleLabels = [
    'agriculteur' => 'Agriculteur',
    'acheteur' => 'Acheteur',
    'administrateur' => 'Administrateur',
];
$details = [
    'E-mail' => (string) $user['email'],
    'Téléphone' => trim((string) $user['telephone']),
    'Ville' => trim((string) $user['ville']),
    'Rôle' => $roleLabels[$user['role']] ?? (string) $user['role'],
    'État du compte' => (int) $user['actif'] === 1 ? 'Actif' : 'Désactivé',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche utilisateur — AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
    <link rel="stylesheet" href="user-sheet.css">
</head>
<body class="user-sheet-page">
    <div class="user-sheet-toolbar">
        <a class="button secondary" href="signalements.php">Retour à la modération</a>
        <button class="button" type="button" onclick="window.print()">Imprimer / enregistrer en PDF</button>
    </div>
    <main class="user-sheet">
        <header class="user-sheet-brand">
            <a class="brand" href="dashboard.php">AgriLoop</a>
            <span>Administration · Modération</span>
        </header>
        <section class="user-sheet-intro">
            <p class="eyebrow">Fiche de compte</p>
            <h1><?= eUserSheet($fullName !== '' ? $fullName : 'Utilisateur') ?></h1>
            <p>Informations du compte consultées depuis la modération.</p>
            <span class="user-sheet-status <?= (int) $user['actif'] === 1 ? 'is-active' : 'is-inactive' ?>">
                <?= (int) $user['actif'] === 1 ? 'Compte actif' : 'Compte désactivé' ?>
            </span>
        </section>
        <section class="user-sheet-details" aria-labelledby="userDetailsTitle">
            <h2 id="userDetailsTitle">Informations de la personne</h2>
            <table>
                <tbody>
                <tr>
                    <th scope="row">Nom complet</th>
                    <td><?= eUserSheet($fullName !== '' ? $fullName : 'Non renseigné') ?></td>
                </tr>
                <?php foreach ($details as $label => $value): ?>
                    <?php if ($value !== ''): ?>
                        <tr>
                            <th scope="row"><?= eUserSheet($label) ?></th>
                            <td><?= eUserSheet($value) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <footer class="user-sheet-footer">Document confidentiel · AgriLoop</footer>
    </main>
</body>
</html>
