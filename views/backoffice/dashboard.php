<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

require_once __DIR__ . '/../../controller/AssociationController.php';
require_once __DIR__ . '/../../controller/DonController.php';
require_once __DIR__ . '/../../config/Database.php';

$associationController = new AssociationController(Association::createWithDatabase());
$donController = new DonController(Don::createWithDatabase());

$donController->expirePending();
$associations = $associationController->index();
$dons = $donController->index();
$stats = (new Don(Database::getConnexion()))->stats();
$moderationStats = Database::getConnexion()->query(
    "SELECT
        (SELECT COUNT(*) FROM avis) AS total_avis,
        (SELECT COUNT(*) FROM signalement) AS total_signalements,
        (SELECT COUNT(*) FROM signalement WHERE statut = 'attente') AS signalements_en_attente"
)->fetch();

function eDashboard(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord | AgriLoop</title>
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
            <a class="admin-nav-link active" href="dashboard.php">Vue generale</a>
            <a class="admin-nav-link" href="utilisateurs.php">Utilisateurs</a>
            <a class="admin-nav-link" href="offres.php">Offres et produits</a>
            <a class="admin-nav-link" href="signalements.php">Avis et signalements</a>
            <p class="nav-title">Gestion</p>
            <a class="admin-nav-link" href="associations.php">Associations <span><?= count($associations) ?></span></a>
            <a class="admin-nav-link" href="dons.php">Dons <span><?= (int) ($stats['total'] ?? 0) ?></span></a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="eyebrow">Module administrateur</p>
                <h1>Tableau de bord</h1>
            </div>
            <a class="button secondary" href="../../index.php">Retour au site</a>
        </header>

        <section class="admin-content">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">Administration</p>
                    <h2>Gestion du module Dons et Associations</h2>
                    <p class="subtitle">Accedez aux deux sections reservees a l'administrateur.</p>
                </div>
            </div>

            <div class="stats-grid">
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span><p>Total des associations</p></div><strong><?= count($associations) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><p>Associations en attente</p></div><strong><?= count(array_filter($associations, static fn(array $a): bool => $a['statut'] === 'en_attente')) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-box2-heart" aria-hidden="true"></i></span><p>Total des dons</p></div><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-clock-history" aria-hidden="true"></i></span><p>Dons en attente</p></div><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-chat-square-text" aria-hidden="true"></i></span><p>Total des avis</p></div><strong><?= (int) ($moderationStats['total_avis'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--rose"><i class="bi bi-flag" aria-hidden="true"></i></span><p>Total des signalements</p></div><strong><?= (int) ($moderationStats['total_signalements'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--rose"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span><p>Signalements en attente</p></div><strong><?= (int) ($moderationStats['signalements_en_attente'] ?? 0) ?></strong></article>
            </div>

            <section class="grid-layout">
                <article class="card form-card">
                    <div class="card-heading">
                        <span class="card-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                        <div><p class="eyebrow">Administration</p><h2>Utilisateurs</h2></div>
                    </div>
                    <p>Créer, consulter, modifier les rôles et supprimer les utilisateurs.</p>
                    <a class="button" href="utilisateurs.php">Gerer les utilisateurs</a>
                </article>

                <article class="card form-card">
                    <div class="card-heading">
                        <span class="card-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
                        <div><p class="eyebrow">Administration</p><h2>Associations</h2></div>
                    </div>
                    <p>Accepter, modifier ou supprimer les demandes d'association des acheteurs.</p>
                    <a class="button" href="associations.php">Gerer les associations</a>
                </article>

                <article class="card form-card">
                    <div class="card-heading">
                        <span class="card-icon"><i class="bi bi-box2-heart" aria-hidden="true"></i></span>
                        <div><p class="eyebrow">Administration</p><h2>Dons</h2></div>
                    </div>
                    <p>Consulter, confirmer, annuler, modifier ou supprimer les dons des agriculteurs.</p>
                    <a class="button" href="dons.php">Gerer les dons</a>
                </article>
            </section>
        </section>
    </main>
</div>
</body>
</html>
