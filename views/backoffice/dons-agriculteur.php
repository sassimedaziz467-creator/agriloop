<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser) {
    header('Location: ../frontoffice/login.php');
    exit;
}
if (($currentUser['role'] ?? '') !== 'agriculteur') {
    http_response_code(403);
    exit('Acces reserve aux agriculteurs.');
}

require_once __DIR__ . '/../../controller/DonController.php';

$controller = new DonController(Don::createWithDatabase());
$userId = (int) $currentUser['id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session invalide. Rechargez la page.'];
    } elseif ((string) ($_POST['action'] ?? '') === 'cancel') {
        $result = $controller->cancelForUser((int) ($_POST['id'] ?? 0), $userId);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Votre don a ete annule.']
            : ['type' => 'error', 'message' => $result['errors']['don'] ?? 'Annulation impossible.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
    }

    header('Location: dons-agriculteur.php');
    exit;
}

$filters = $controller->normalizeFilters($_GET);
$overview = $controller->farmerOverview($userId, $filters);
$donations = $overview['history'];
$stats = $overview['stats'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eFarmerDashboard(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes dons | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dons-agriculteur.php"><span class="brand-mark"></span><span>AgriLoop<small>Espace agriculteur</small></span></a>
        <nav aria-label="Navigation agriculteur">
            <p class="nav-title">Mes activites</p>
            <a class="admin-nav-link active" href="dons-agriculteur.php">Mes dons <span><?= (int) ($stats['total'] ?? 0) ?></span></a>
            <a class="admin-nav-link" href="../frontoffice/don.php">Proposer un don</a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../frontoffice/profil.php">Mon profil</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Espace agriculteur</p><h1>Tableau de bord des dons</h1></div>
            <a class="button secondary" href="../frontoffice/don.php">Proposer un don</a>
        </header>
        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eFarmerDashboard($flash['type']) ?>" role="status"><?= eFarmerDashboard($flash['message']) ?></div>
            <?php endif; ?>
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Rechercher dans mon historique</h2><p class="subtitle">Filtrez vos dons par produit, association, statut ou date de retrait.</p></div>
                    <form class="filter-form" method="get">
                        <div class="filter-field">
                            <label for="q">Recherche</label>
                            <input id="q" name="q" type="search" maxlength="100" placeholder="Produit ou association..." value="<?= eFarmerDashboard($filters['q']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="statut">Statut</label>
                            <select id="statut" name="statut">
                                <option value="">Tous les statuts</option>
                                <?php foreach (['en_attente' => 'En attente', 'confirme' => 'Confirmes', 'annule' => 'Annules', 'expire' => 'Expires'] as $value => $label): ?>
                                    <option value="<?= eFarmerDashboard($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>><?= eFarmerDashboard($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label for="date_from">Retrait du</label>
                            <input id="date_from" name="date_from" type="date" value="<?= eFarmerDashboard($filters['date_from']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="date_to">au</label>
                            <input id="date_to" name="date_to" type="date" value="<?= eFarmerDashboard($filters['date_to']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="sort">Trier par</label>
                            <select id="sort" name="sort">
                                <?php foreach (['created_desc' => 'Plus recents', 'created_asc' => 'Plus anciens', 'date_asc' => 'Retrait croissant', 'date_desc' => 'Retrait decroissant', 'quantity_asc' => 'Quantite croissante', 'quantity_desc' => 'Quantite decroissante', 'product_asc' => 'Produit A-Z', 'status_asc' => 'Statut'] as $value => $label): ?>
                                    <option value="<?= eFarmerDashboard($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= eFarmerDashboard($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-actions">
                            <button class="button secondary" type="submit">Filtrer</button>
                            <a class="button neutral" href="dons-agriculteur.php">Effacer</a>
                        </div>
                    </form>
                </div>
            </section>
            <div class="stats-grid">
                <article class="stat-card"><p>Repartitions</p><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Quantite proposee</p><strong><?= number_format((float) ($stats['quantite_totale'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
                <article class="stat-card"><p>Dons confirmes</p><strong><?= (int) ($stats['confirmes'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Quantite confirmee</p><strong><?= number_format((float) ($stats['quantite_confirme'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
                <article class="stat-card"><p>En attente</p><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Annules / expires</p><strong><?= (int) ($stats['annules'] ?? 0) ?> / <?= (int) ($stats['expires'] ?? 0) ?></strong></article>
            </div>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Mon historique</h2><p class="subtitle">Vous pouvez modifier ou annuler vos dons en attente. Seul un administrateur peut confirmer ou supprimer un don.</p></div>
                    <?php $exportQuery = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== '')); ?>
                    <a class="button secondary" href="../frontoffice/export-mes-dons.php<?= $exportQuery !== '' ? '?' . eFarmerDashboard($exportQuery) : '' ?>">Exporter mon PDF</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Produit</th><th>Association</th><th>Quantite</th><th>Retrait</th><th>Consommation</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (!$donations): ?>
                            <tr><td colspan="7" class="empty">Aucun don ne correspond aux filtres.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><strong><?= eFarmerDashboard($donation['produit']) ?></strong></td>
                                <td><?= eFarmerDashboard($donation['association_nom']) ?></td>
                                <td><?= number_format((float) $donation['quantite'], 1, ',', ' ') ?> kg</td>
                                <td><?= eFarmerDashboard($donation['date_retrait']) ?></td>
                                <td><?= eFarmerDashboard($donation['date_consommation'] ?? '') ?></td>
                                <td><span class="status <?= eFarmerDashboard($donation['statut']) ?>"><?= eFarmerDashboard(str_replace('_', ' ', $donation['statut'])) ?></span></td>
                                <td>
                                    <?php if ($donation['statut'] === 'en_attente'): ?>
                                        <a class="button secondary" href="modifier-don-agriculteur.php?id=<?= (int) $donation['id'] ?>">Modifier</a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Annuler ce don ?');">
                                            <input type="hidden" name="csrf_token" value="<?= eFarmerDashboard($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="id" value="<?= (int) $donation['id'] ?>">
                                            <button class="button neutral" type="submit">Annuler</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="subtitle">Aucune action disponible</span>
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
