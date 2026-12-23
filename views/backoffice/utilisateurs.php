<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

require_once __DIR__ . '/../../controller/UtilisateurController.php';
require_once __DIR__ . '/../../model/Utilisateur.php';

$controller = new UtilisateurController(Utilisateur::createWithDatabase());

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session invalide. Rechargez la page.'];
        header('Location: utilisateurs.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'deactivate') {
        $result = $controller->deactivateByAdmin($id, $currentUserId);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Utilisateur desactive.']
            : ['type' => 'error', 'message' => ($result['errors']['utilisateur'] ?? 'Modification impossible.')];
        header('Location: utilisateurs.php');
        exit;
    } elseif ($action === 'delete') {
        $result = $controller->delete($id, $currentUserId);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Utilisateur supprime.']
            : ['type' => 'error', 'message' => ($result['errors']['utilisateur'] ?? 'Suppression impossible.')];
        header('Location: utilisateurs.php');
        exit;
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
        header('Location: utilisateurs.php');
        exit;
    }
}

$users = $controller->all();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eUser(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des utilisateurs | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark"></span><span>AgriLoop<small>Administration</small></span></a>
        <nav aria-label="Navigation du back-office">
            <p class="nav-title">Tableau de bord</p>
            <a class="admin-nav-link" href="dashboard.php">Vue generale</a>
            <a class="admin-nav-link active" href="utilisateurs.php">Utilisateurs <span><?= count($users) ?></span></a>
            <a class="admin-nav-link" href="offres.php">Offres et produits</a>
            <a class="admin-nav-link" href="signalements.php">Avis et signalements</a>
            <p class="nav-title">Gestion</p>
            <a class="admin-nav-link" href="associations.php">Associations</a>
            <a class="admin-nav-link" href="dons.php">Dons</a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Gestion des comptes</p><h1>Utilisateurs</h1></div>
            <a class="button secondary" href="dashboard.php">Tableau de bord</a>
        </header>

        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eUser($flash['type']) ?>" role="alert"><?= eUser($flash['message']) ?></div>
            <?php endif; ?>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Tous les utilisateurs</h2><p class="subtitle">Les seules actions administratives sont la desactivation et la suppression des comptes.</p></div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Utilisateur</th><th>Email</th><th>Telephone</th><th>Ville</th><th>Role</th><th>Etat</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$users): ?>
                            <tr><td colspan="7" class="empty">Aucun utilisateur.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><strong><?= eUser($user['prenom'] . ' ' . $user['nom']) ?></strong><small>#<?= (int) $user['id'] ?></small></td>
                                <td><?= eUser($user['email']) ?></td>
                                <td><?= eUser($user['telephone']) ?></td>
                                <td><?= eUser($user['ville']) ?></td>
                                <td><span class="status <?= eUser($user['role']) ?>"><?= eUser($user['role']) ?></span></td>
                                <td><span class="status <?= ((int) ($user['actif'] ?? 1) === 1) ? 'active' : 'inactive' ?>"><?= ((int) ($user['actif'] ?? 1) === 1) ? 'Actif' : 'Desactive' ?></span></td>
                                <td class="admin-actions">
                                    <?php if ((int) $user['id'] !== $currentUserId && (int) ($user['actif'] ?? 1) === 1): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= eUser($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <button class="icon-button" type="submit">Desactiver</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ((int) $user['id'] !== $currentUserId): ?>
                                        <form method="post" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                                            <input type="hidden" name="csrf_token" value="<?= eUser($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <button class="icon-button danger" type="submit">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </main>
</div>
</body>
</html>
