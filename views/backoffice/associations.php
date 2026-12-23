<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

require_once __DIR__ . '/../../controller/AssociationController.php';

$controller = new AssociationController(Association::createWithDatabase());

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session invalide. Rechargez la page.'];
        header('Location: associations.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'accept') {
        $result = $controller->updateStatut((int) ($_POST['id'] ?? 0), 'active');
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Association acceptee.']
            : ['type' => 'error', 'message' => 'Impossible d accepter cette association.'];
        header('Location: associations.php');
        exit;
    } elseif ($action === 'delete') {
        $result = $controller->delete((int) ($_POST['id'] ?? 0));
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Association supprimee.']
            : ['type' => 'error', 'message' => ($result['errors']['association'] ?? 'Suppression impossible.')];
        header('Location: associations.php');
        exit;
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
        header('Location: associations.php');
        exit;
    }
}

$associations = $controller->index();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eAdminAssociation(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des associations | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css?v=20261222-4">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dons.php"><span class="brand-mark"></span><span>AgriLoop<small>Administration</small></span></a>
        <nav aria-label="Navigation du back-office">
            <p class="nav-title">Tableau de bord</p>
            <a class="admin-nav-link" href="dashboard.php">Vue generale</a>
            <a class="admin-nav-link" href="utilisateurs.php">Utilisateurs</a>
            <a class="admin-nav-link" href="offres.php">Offres et produits</a>
            <a class="admin-nav-link" href="signalements.php">Avis et signalements</a>
            <p class="nav-title">Gestion</p>
            <a class="admin-nav-link active" href="associations.php">Associations <span><?= count($associations) ?></span></a>
            <a class="admin-nav-link" href="dons.php">Dons</a>
            <p class="nav-title">Navigation</p>
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Module administrateur</p><h1>Gestion des associations</h1></div>
            <a class="button secondary" href="dons.php">Voir les dons</a>
        </header>

        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eAdminAssociation($flash['type']) ?>" role="alert"><?= eAdminAssociation($flash['message']) ?></div>
            <?php endif; ?>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Associations enregistrees</h2><p class="subtitle">Gestion reservée à l'administrateur.</p></div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Association</th><th>Domaine</th><th>Ville</th><th>Responsable</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$associations): ?>
                            <tr><td colspan="6" class="empty">Aucune association.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($associations as $association): ?>
                            <tr>
                                <td>
                                    <?php $imageFilename = (string) ($association['image_path'] ?? ''); ?>
                                    <?php if (ImageStorage::isValidFilename($imageFilename)): ?>
                                        <img class="association-table-photo" src="../../uploads/associations/<?= rawurlencode($imageFilename) ?>" alt="">
                                    <?php endif; ?>
                                    <strong><?= eAdminAssociation($association['nom']) ?></strong><small><?= eAdminAssociation($association['email']) ?></small>
                                </td>
                                <td><?= eAdminAssociation($association['domaine']) ?></td>
                                <td><?= eAdminAssociation($association['ville']) ?></td>
                                <td><?= eAdminAssociation($association['responsable']) ?></td>
                                <td><span class="status <?= eAdminAssociation($association['statut']) ?>"><?= eAdminAssociation($association['statut']) ?></span></td>
                                <td class="admin-actions">
                                    <?php if ($association['statut'] === 'en_attente'): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= eAdminAssociation($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="accept">
                                            <input type="hidden" name="id" value="<?= (int) $association['id'] ?>">
                                            <button class="icon-button" type="submit">Accepter</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Supprimer cette association ?');">
                                        <input type="hidden" name="csrf_token" value="<?= eAdminAssociation($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $association['id'] ?>">
                                        <button class="icon-button danger" type="submit">Supprimer</button>
                                    </form>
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
