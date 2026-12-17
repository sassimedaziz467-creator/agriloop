<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser) {
    header('Location: ../frontoffice/login.php');
    exit;
}
if (($currentUser['role'] ?? '') !== 'acheteur') {
    http_response_code(403);
    exit('Acces reserve aux acheteurs.');
}

require_once __DIR__ . '/../../controller/AssociationController.php';

$associationController = new AssociationController(Association::createWithDatabase());
$userId = (int) $currentUser['id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session invalide. Rechargez la page.'];
    } elseif ((string) ($_POST['action'] ?? '') === 'cancel') {
        $result = $associationController->cancelForUser((int) ($_POST['id'] ?? 0), $userId);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Votre association a ete annulee.']
            : ['type' => 'error', 'message' => $result['errors']['association'] ?? 'Annulation impossible.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
    }

    header('Location: associations-acheteur.php');
    exit;
}

$filters = $associationController->normalizeFilters($_GET);
$associations = $associationController->forUser($userId, $filters);
$stats = $associationController->statistics($filters, $userId);
$exportQuery = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== ''));
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eBuyerAssociations(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes associations | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="associations-acheteur.php"><span class="brand-mark"></span><span>AgriLoop<small>Espace acheteur</small></span></a>
        <nav aria-label="Navigation acheteur">
            <p class="nav-title">Mes activites</p>
            <a class="admin-nav-link active" href="associations-acheteur.php">Mes associations <span><?= count($associations) ?></span></a>
            <a class="admin-nav-link" href="../frontoffice/association.php">Enregistrer une association</a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../frontoffice/profil.php">Mon profil</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Espace acheteur</p><h1>Tableau de bord des associations</h1></div>
            <a class="button secondary" href="../frontoffice/association.php">Enregistrer une association</a>
        </header>
        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eBuyerAssociations($flash['type']) ?>" role="status"><?= eBuyerAssociations($flash['message']) ?></div>
            <?php endif; ?>
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div><h2>Rechercher dans mon historique</h2><p class="subtitle">Consultez les associations creees par votre compte.</p></div>
                    <form class="filter-form" method="get">
                        <div class="filter-field">
                            <label for="q">Recherche</label>
                            <input id="q" name="q" type="search" maxlength="100" placeholder="Association, produit, ville..." value="<?= eBuyerAssociations($filters['q']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="statut">Statut</label>
                            <select id="statut" name="statut">
                                <option value="">Tous les statuts</option>
                                <?php foreach (['en_attente' => 'En attente', 'active' => 'Actives', 'inactive' => 'Inactives'] as $value => $label): ?>
                                    <option value="<?= eBuyerAssociations($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>><?= eBuyerAssociations($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label for="date_from">Inscrite du</label>
                            <input id="date_from" name="date_from" type="date" value="<?= eBuyerAssociations($filters['date_from']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="date_to">au</label>
                            <input id="date_to" name="date_to" type="date" value="<?= eBuyerAssociations($filters['date_to']) ?>">
                        </div>
                        <div class="filter-field">
                            <label for="sort">Trier par</label>
                            <select id="sort" name="sort">
                                <?php foreach (['created_desc' => 'Plus recentes', 'created_asc' => 'Plus anciennes', 'name_asc' => 'Nom A-Z', 'name_desc' => 'Nom Z-A', 'status_asc' => 'Statut', 'capacity_desc' => 'Capacite', 'need_desc' => 'Besoins'] as $value => $label): ?>
                                    <option value="<?= eBuyerAssociations($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= eBuyerAssociations($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-actions">
                            <button class="button secondary" type="submit">Filtrer</button>
                            <a class="button neutral" href="associations-acheteur.php">Effacer</a>
                        </div>
                    </form>
                    <a class="button secondary" href="export-mes-associations.php<?= $exportQuery !== '' ? '?' . eBuyerAssociations($exportQuery) : '' ?>">Exporter mon PDF</a>
                </div>
            </section>
            <div class="stats-grid">
                <article class="stat-card"><p>Associations filtrees</p><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Actives</p><strong><?= (int) ($stats['actives'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>En attente</p><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Inactives</p><strong><?= (int) ($stats['inactives'] ?? 0) ?></strong></article>
                <article class="stat-card"><p>Objectifs mensuels cumules</p><strong><?= number_format((float) ($stats['objectif_total_kg'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
            </div>

            <?php if (!$associations): ?>
                <section class="admin-panel">
                    <div class="admin-panel-head"><div><h2>Aucune association correspondante</h2><p class="subtitle">Ajustez les filtres ou enregistrez une association.</p></div></div>
                    <div style="padding:20px;"><a class="button" href="../frontoffice/association.php">Creer une demande</a></div>
                </section>
            <?php endif; ?>

            <?php foreach ($associations as $association): ?>
                <?php
                    $goal = (float) $association['objectif_mensuel_kg'];
                    $goalReceived = (float) $association['objectif_mensuel_recu_kg'];
                    $goalPercent = $goal > 0 ? (int) round(($goalReceived / $goal) * 100) : 0;
                    $goalBar = min(100, max(0, $goalPercent));
                    $capacity = (float) $association['capacite_kg'];
                    $capacityUsed = (float) $association['capacite_mensuelle_utilisee_kg'];
                    $capacityRemaining = max(0, $capacity - $capacityUsed);
                ?>
                <section class="admin-panel" style="margin-bottom:20px;">
                    <div class="admin-panel-head">
                        <div>
                            <h2><?= eBuyerAssociations($association['nom']) ?></h2>
                            <p class="subtitle"><?= eBuyerAssociations($association['ville']) ?> · <?= eBuyerAssociations($association['domaine']) ?> · Enregistree le <?= !empty($association['created_at']) ? date('d/m/Y', strtotime($association['created_at'])) : '—' ?> · Seul un administrateur peut accepter ou supprimer</p>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span class="status <?= eBuyerAssociations($association['statut']) ?>"><?= eBuyerAssociations(str_replace('_', ' ', $association['statut'])) ?></span>
                            <?php if (in_array($association['statut'], ['en_attente', 'active'], true)): ?>
                                <a class="button secondary" href="modifier-association-acheteur.php?id=<?= (int) $association['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Annuler cette association ?');">
                                    <input type="hidden" name="csrf_token" value="<?= eBuyerAssociations($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="id" value="<?= (int) $association['id'] ?>">
                                    <button class="button neutral" type="submit">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($association['statut'] === 'en_attente'): ?>
                        <div style="padding:16px 20px 0;"><p class="alert" role="status">Votre demande est en attente de validation par un administrateur.</p></div>
                    <?php endif; ?>
                    <div class="stats-grid">
                        <article class="stat-card">
                            <p>Objectif mensuel · <?= date('m/Y') ?></p>
                            <strong><?= $goal > 0 ? number_format($goalPercent, 0, ',', ' ') . ' %' : 'Non defini' ?></strong>
                            <small><?= number_format($goalReceived, 1, ',', ' ') ?> / <?= number_format($goal, 1, ',', ' ') ?> kg confirmes</small>
                            <?php if ($goal > 0): ?><div class="association-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $goalBar ?>"><span style="width: <?= $goalBar ?>%"></span></div><?php endif; ?>
                        </article>
                        <article class="stat-card">
                            <p>Capacite mensuelle</p>
                            <strong><?= number_format($capacityRemaining, 1, ',', ' ') ?> kg</strong>
                            <?php if ($capacity <= 0): ?>
                                <small>Definissez une capacite positive pour permettre la reception de dons.</small>
                            <?php else: ?>
                                <small>restants · <?= number_format($capacityUsed, 1, ',', ' ') ?> / <?= number_format($capacity, 1, ',', ' ') ?> kg utilises</small>
                            <?php endif; ?>
                        </article>
                        <article class="stat-card">
                            <p>Produit demande</p>
                            <strong><?= eBuyerAssociations($association['produit_demande'] ?: 'Non defini') ?></strong>
                            <small><?= number_format((float) $association['besoin_total_kg'], 1, ',', ' ') ?> kg demandes</small>
                        </article>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Produit demande</th><th>Quantite demandee</th><th>Recu</th><th>Reserve</th><th>Besoin restant</th></tr></thead>
                            <tbody>
                            <?php if (trim((string) $association['produit_demande']) === ''): ?>
                                <tr><td colspan="5" class="empty">Aucun besoin produit enregistre.</td></tr>
                            <?php else: ?>
                                <?php $remainingNeed = max(0, (float) $association['quantite_demandee_kg'] - (float) $association['quantite_recue_kg'] - (float) $association['quantite_reservee_kg']); ?>
                                <tr>
                                    <td><strong><?= eBuyerAssociations($association['produit_demande']) ?></strong></td>
                                    <td><?= number_format((float) $association['quantite_demandee_kg'], 1, ',', ' ') ?> kg</td>
                                    <td><?= number_format((float) $association['quantite_recue_kg'], 1, ',', ' ') ?> kg</td>
                                    <td><?= number_format((float) $association['quantite_reservee_kg'], 1, ',', ' ') ?> kg</td>
                                    <td><?= number_format($remainingNeed, 1, ',', ' ') ?> kg</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (in_array($association['statut'], ['en_attente', 'active'], true)): ?>
                        <div style="padding:20px;border-top:1px solid var(--border-color,#e5e7eb);">
                            <p class="subtitle">Le produit demande et sa quantite se modifient avec les informations de l'association. La validation et la suppression restent reservees a l'administrateur.</p>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </section>
    </main>
</div>
</body>
</html>
