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
    } elseif ((string) ($_POST['action'] ?? '') === 'delete') {
        $result = $controller->deleteForUser((int) ($_POST['id'] ?? 0), $userId);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Votre don a ete supprime.']
            : ['type' => 'error', 'message' => $result['errors']['don'] ?? 'Suppression impossible.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
    }

    header('Location: dons-agriculteur.php');
    exit;
}

$filters = $controller->normalizeFilters($_GET);
$overview = $controller->farmerOverview($userId, $filters);
$leaderboard = $controller->donorLeaderboard();
$myRank = null;
$myScore = null;
foreach ($leaderboard as $rank => $donor) {
    if ((int) $donor['donor_id'] === $userId) {
        $myRank = $rank + 1;
        $myScore = (float) $donor['score'];
        break;
    }
}
$leaderboard = array_slice($leaderboard, 0, 5);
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
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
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
                <div class="admin-panel-head filter-panel-head">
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
                                <?php foreach (['en_attente' => 'En attente', 'confirme' => 'Confirmes', 'annule' => 'Annules', 'expire' => 'Expires', 'termine' => 'Retraits termines'] as $value => $label): ?>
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
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><p>Dons proposes</p></div><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-basket" aria-hidden="true"></i></span><p>Quantite proposee</p></div><strong><?= number_format((float) ($stats['quantite_totale'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><p>Dons confirmes</p></div><strong><?= (int) ($stats['confirmes'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-box2-heart" aria-hidden="true"></i></span><p>Quantite confirmee</p></div><strong><?= number_format((float) ($stats['quantite_confirme'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><p>En attente</p></div><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--rose"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></span><p>Annules / expires</p></div><strong><?= (int) ($stats['annules'] ?? 0) ?> / <?= (int) ($stats['expires'] ?? 0) ?></strong></article>
            </div>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Classement des donateurs</h2><p class="subtitle">Score sur 100 : 60 % note moyenne apres retrait + 40 % quantite remise, comparee au meilleur donateur.</p></div>
                    <?php if ($myRank !== null): ?><span class="status active">Votre rang : #<?= $myRank ?> · <?= number_format($myScore, 1, ',', ' ') ?>/100</span><?php endif; ?>
                </div>
                <div class="donor-ranking-grid">
                    <?php if (!$leaderboard): ?>
                        <article class="stat-card"><p>Votre score apparaitra apres un premier retrait termine.</p></article>
                    <?php endif; ?>
                    <?php foreach ($leaderboard as $rank => $donor): ?>
                        <?php $score = (float) $donor['score']; ?>
                        <article class="stat-card donor-score-card">
                            <div class="donor-score-head">
                                <span class="donor-rank-bubble <?= $rank === 0 ? 'is-top-rank' : '' ?>"><i class="bi bi-trophy-fill" aria-hidden="true"></i> #<?= $rank + 1 ?></span>
                                <p><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= eFarmerDashboard($donor['ville']) ?></p>
                            </div>
                            <strong><?= eFarmerDashboard($donor['prenom'] . ' ' . $donor['nom']) ?></strong>
                            <div class="donor-score-metrics">
                                <span class="score-highlight"><i class="bi bi-stars" aria-hidden="true"></i> <?= number_format($score, 1, ',', ' ') ?>/100</span>
                                <span><i class="bi bi-star-fill" aria-hidden="true"></i> <?= number_format((float) $donor['average_rating'], 1, ',', ' ') ?>/5 · <?= (int) $donor['rating_count'] ?> avis</span>
                                <span><i class="bi bi-box-seam" aria-hidden="true"></i> <?= number_format((float) $donor['completed_kg'], 1, ',', ' ') ?> kg · <?= (int) $donor['completed_count'] ?> retraits</span>
                            </div>
                            <div class="score-track" role="meter" aria-label="Score du donateur" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= number_format($score, 1, '.', '') ?>"><span style="width: <?= min(100, max(0, $score)) ?>%"></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Mon historique</h2><p class="subtitle">Vous pouvez modifier ou supprimer vos dons tant qu'ils sont en attente. Un don confirme par l'administrateur n'est plus modifiable.</p></div>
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
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer definitivement ce don ?');">
                                            <input type="hidden" name="csrf_token" value="<?= eFarmerDashboard($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $donation['id'] ?>">
                                            <button class="button neutral" type="submit">Supprimer</button>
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
