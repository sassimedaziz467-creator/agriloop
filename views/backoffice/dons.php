<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

require_once __DIR__ . '/../../controller/DonController.php';
require_once __DIR__ . '/../../model/Association.php';

$controller = new DonController(Don::createWithDatabase());
$controller->expirePending();
$associationModel = Association::createWithDatabase();
$statusLabels = [
    'en_attente' => 'En attente',
    'confirme' => 'Confirme',
    'annule' => 'Annule',
    'expire' => 'Expire',
    'termine' => 'Retrait termine',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session invalide. Rechargez la page.'];
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');

        if (in_array($action, ['confirme', 'annule', 'termine'], true)) {
            $result = $controller->updateStatut($id, $action);
            $_SESSION['flash'] = $result['success']
                ? ['type' => 'success', 'message' => 'Statut du don mis a jour.']
                : ['type' => 'error', 'message' => 'Cette transition de statut est impossible.'];
        } elseif ($action === 'delete') {
            $result = $controller->delete($id);
            $_SESSION['flash'] = $result['success']
                ? ['type' => 'success', 'message' => 'Don supprime.']
                : ['type' => 'error', 'message' => 'Suppression impossible.'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
        }
    }

    header('Location: dons.php');
    exit;
}

$filtre = in_array($_GET['statut'] ?? '', ['en_attente', 'confirme', 'annule', 'expire', 'termine'], true)
    ? (string) $_GET['statut']
    : null;
$dons = $controller->index($filtre);
$stats = (new Don(Database::getConnexion()))->stats();
$associations = $associationModel->all();
$associationsActives = $controller->associationsActives();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eBack(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des dons | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dons.php"><span class="brand-mark"></span><span>AgriLoop<small>Administration</small></span></a>
        <nav aria-label="Navigation du back-office">
            <p class="nav-title">Vue generale</p>
            <a class="admin-nav-link" href="dashboard.php">⌂ Tableau de bord</a>
            <a class="admin-nav-link" href="utilisateurs.php">♙ Utilisateurs</a>
            <a class="admin-nav-link" href="offres.php">Offres et produits</a>
            <a class="admin-nav-link" href="signalements.php">Avis et signalements</a>
            <p class="nav-title">Gestion</p>
            <a class="admin-nav-link" href="associations.php">♧ Associations <span><?= count($associations) ?></span></a>
            <a class="admin-nav-link active" href="dons.php" aria-current="page">♡ Dons <span><?= (int) ($stats['total'] ?? 0) ?></span></a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Espace de gestion</p><h1>Gestion des dons</h1></div>
            <a class="button secondary" href="../frontoffice/don.php">Retour au formulaire</a>
        </header>

        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eBack($flash['type']) ?>" role="alert"><?= eBack($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-heading">
                <div><p class="eyebrow">Suivi des échanges</p><h2>Dons proposés</h2><p class="subtitle">Consultez, confirmez ou annulez les dons enregistrés.</p></div>
                <a class="button" href="../frontoffice/don.php">+ Nouveau don</a>
            </div>

            <div class="stats-grid">
                <article class="stat-card"><p>Total des dons</p><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>En attente</p><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Dons confirmés</p><strong><?= (int) ($stats['confirmes'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Retraits terminés</p><strong><?= (int) ($stats['termines'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Dons expirés</p><strong><?= (int) ($stats['expires'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Retraits en retard</p><strong><?= (int) ($stats['retraits_en_retard'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Quantité confirmée</p><strong><?= number_format((float) ($stats['quantite_confirme'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
                <article class="stat-card"><p>Quantité remise</p><strong><?= number_format((float) ($stats['quantite_terminee'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
            </div>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Historique des dons</h2><p class="subtitle">Données liées aux associations approuvées.</p></div>
                    <form class="filter-form" method="get">
                        <label for="statut" class="eyebrow">Filtre</label>
                        <select id="statut" name="statut" onchange="this.form.submit()">
                            <option value="" <?= $filtre === null ? 'selected' : '' ?>>Tous les statuts</option>
                            <option value="en_attente" <?= $filtre === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="confirme" <?= $filtre === 'confirme' ? 'selected' : '' ?>>Confirmés</option>
                            <option value="annule" <?= $filtre === 'annule' ? 'selected' : '' ?>>Annulés</option>
                            <option value="expire" <?= $filtre === 'expire' ? 'selected' : '' ?>>Expirés</option>
                            <option value="termine" <?= $filtre === 'termine' ? 'selected' : '' ?>>Retraits terminés</option>
                        </select>
                    </form>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Association</th><th>Quantité</th><th>Retrait</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$dons): ?>
                            <tr><td colspan="5" class="empty">Aucun don ne correspond au filtre.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($dons as $don): ?>
                            <?php $retraitEnRetard = $don['statut'] === 'confirme' && $don['date_retrait'] < date('Y-m-d'); ?>
                            <tr>
                                <td><strong><?= eBack($don['association_nom']) ?></strong><small><?= eBack($don['association_responsable']) ?></small></td>
                                <td><?= number_format((float) $don['quantite'], 1, ',', ' ') ?> kg</td>
                                <td><?= date('d/m/Y', strtotime($don['date_retrait'])) ?></td>
                                <td><span class="status <?= eBack($don['statut']) ?><?= $retraitEnRetard ? ' overdue' : '' ?>"><?= eBack($retraitEnRetard ? 'Retrait en retard' : ($statusLabels[$don['statut']] ?? $don['statut'])) ?></span></td>
                                <td class="admin-actions">
                                    <?php if ($don['statut'] === 'en_attente'): ?>
                                        <form method="post"><input type="hidden" name="csrf_token" value="<?= eBack($_SESSION['csrf_token']) ?>"><input type="hidden" name="id" value="<?= (int) $don['id'] ?>"><input type="hidden" name="action" value="confirme"><button class="icon-button" type="submit">Confirmer</button></form>
                                    <?php endif; ?>
                                    <?php if ($don['statut'] === 'confirme'): ?>
                                        <form method="post" onsubmit="return confirm('Confirmer que le don a bien ete retire ?');"><input type="hidden" name="csrf_token" value="<?= eBack($_SESSION['csrf_token']) ?>"><input type="hidden" name="id" value="<?= (int) $don['id'] ?>"><input type="hidden" name="action" value="termine"><button class="icon-button" type="submit">Retrait effectué</button></form>
                                    <?php endif; ?>
                                    <?php if (in_array($don['statut'], ['en_attente', 'confirme'], true)): ?>
                                        <form method="post"><input type="hidden" name="csrf_token" value="<?= eBack($_SESSION['csrf_token']) ?>"><input type="hidden" name="id" value="<?= (int) $don['id'] ?>"><input type="hidden" name="action" value="annule"><button class="icon-button" type="submit">Annuler</button></form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Supprimer ce don ?');"><input type="hidden" name="csrf_token" value="<?= eBack($_SESSION['csrf_token']) ?>"><input type="hidden" name="id" value="<?= (int) $don['id'] ?>"><input type="hidden" name="action" value="delete"><button class="icon-button danger" type="submit">Supprimer</button></form>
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
