<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once APP_ROOT . '/controller/ParcelleController.php';
require_once APP_ROOT . '/controller/ConsommationEauController.php';

$route = $_GET['route'] ?? null;
if (is_string($route) && $route !== '') {
    try {
        switch ($route) {
            case 'parcelles':
                (new ParcelleController())->index();
                break;
            case 'parcelle.create':
            case 'backoffice.parcelle.create':
                (new ParcelleController())->create();
                break;
            case 'backoffice.parcelles':
                (new ParcelleController())->index();
                break;
            case 'parcelle.edit':
            case 'parcelle.delete':
            case 'backoffice.parcelle.edit':
            case 'backoffice.parcelle.delete':
                $id = is_string($_GET['id'] ?? null) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
                if ($id === false || $id === null || $id < 1) {
                    http_response_code(400);
                    exit('Identifiant de parcelle invalide.');
                }
                $controller = new ParcelleController();
                if (str_ends_with($route, '.edit')) {
                    $controller->edit((int) $id);
                } else {
                    $controller->delete((int) $id);
                }
                break;
            case 'consommations':
            case 'backoffice.consommations':
                (new ConsommationEauController())->index();
                break;
            case 'consommation.edit':
            case 'consommation.delete':
            case 'backoffice.consommation.edit':
            case 'backoffice.consommation.delete':
                $id = is_string($_GET['id'] ?? null) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
                if ($id === false || $id === null || $id < 1) {
                    http_response_code(400);
                    exit('Identifiant de consommation invalide.');
                }
                $controller = new ConsommationEauController();
                if (str_ends_with($route, '.edit')) {
                    $controller->edit((int) $id);
                } else {
                    $controller->delete((int) $id);
                }
                break;
            default:
                http_response_code(404);
                exit('Page introuvable.');
        }
    } catch (Throwable $exception) {
        error_log('[Agriloop] ' . get_class($exception) . ': ' . $exception->getMessage());
        http_response_code(500);
        echo 'Erreur technique. Vérifiez la base MySQL et la configuration de l’application.';
    }
    exit;
}

require_once __DIR__ . '/config/session.php';
$currentUser = $_SESSION['user'] ?? null;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AgriLoop | Accueil</title>
    <link rel="stylesheet" href="views/frontoffice/styles.css">
    <link rel="stylesheet" href="views/frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="views/frontoffice/agriloop-template.css">
</head>
<body>
<div class="page page-wide">
    <header class="site-header">
        <a class="brand" href="index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a href="index.php" aria-current="page">Accueil</a>
            <a href="index.php?route=parcelles">Parcelles</a>
            <a href="index.php?route=consommations">Consommations d'eau</a>
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="offres.php">Offres</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a href="views/frontoffice/classement-eco.php">Classement</a>
            <a href="avis.php">Avis</a>
            <?php if ($currentUser): ?>
                <a href="views/frontoffice/logout.php">Déconnexion (<?= htmlspecialchars($currentUser['role'], ENT_QUOTES, 'UTF-8') ?>)</a>
            <?php else: ?>
                <a href="views/frontoffice/login.php">Connexion</a>
                <a href="views/frontoffice/register.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>
    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a class="active" href="index.php">Accueil</a>
            <a href="index.php?route=parcelles">Parcelles</a>
            <a href="index.php?route=consommations">Consommations d'eau</a>
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a href="views/frontoffice/classement-eco.php">Classement écologique</a>
            <?php if (($currentUser['role'] ?? '') === 'acheteur'): ?>
                <a href="views/backoffice/associations-acheteur.php">Mes associations</a>
            <?php elseif (($currentUser['role'] ?? '') === 'agriculteur'): ?>
                <a href="views/backoffice/dons-agriculteur.php">Mes dons</a>
            <?php endif; ?>
            <a href="avis.php">Avis</a>
            <?php if ($currentUser): ?>
                <?php if (($currentUser['role'] ?? '') === 'administrateur'): ?>
                    <a href="views/backoffice/dashboard.php">Back-office</a>
                <?php endif; ?>
                <a href="views/frontoffice/profil.php">Mon profil</a>
                <a href="views/frontoffice/logout.php">Déconnexion</a>
            <?php else: ?>
                <a href="views/frontoffice/register.php">Inscription</a>
                <a href="views/frontoffice/login.php">Connexion</a>
            <?php endif; ?>
        </aside>
        <main class="content fo-main">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">Plateforme solidaire</p>
                    <h1>AgriLoop</h1>
                    <p class="subtitle">Gestion des parcelles, consommations d'eau, associations, offres et dons agricoles.</p>
                </div>
            </div>
            <section class="grid-layout home-feature-grid home-modules" aria-label="Découvrir les modules AgriLoop">
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">P</span><div><p class="eyebrow">Agriculture</p><h2>Parcelles</h2></div></div>
                    <p>Consultez, ajoutez et gérez les parcelles agricoles.</p>
                    <a class="button" href="index.php?route=parcelles">Voir les parcelles</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">E</span><div><p class="eyebrow">Hydraulique</p><h2>Consommations d'eau</h2></div></div>
                    <p>Suivez les consommations et les budgets hydriques mensuels.</p>
                    <a class="button" href="index.php?route=consommations">Voir les consommations</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">A</span><div><p class="eyebrow">Partenaires</p><h2>Associations</h2></div></div>
                    <p>Découvrez les partenaires et suivez les besoins en produits agricoles.</p>
                    <a class="button" href="views/frontoffice/association.php">Découvrir les associations</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">D</span><div><p class="eyebrow">Solidarité</p><h2>Dons</h2></div></div>
                    <p>Proposez un produit demandé et suivez son retrait jusqu'à sa remise.</p>
                    <a class="button" href="views/frontoffice/don.php">Proposer un don</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">O</span><div><p class="eyebrow">Marché local</p><h2>Offres</h2></div></div>
                    <p>Consultez les offres agricoles disponibles sur la plateforme.</p>
                    <a class="button" href="offres.php">Parcourir les offres</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">A</span><div><p class="eyebrow">Communauté</p><h2>Avis</h2></div></div>
                    <p>Partagez votre expérience et consultez les retours de la communauté.</p>
                    <a class="button" href="avis.php">Lire les avis</a>
                </article>
                <article class="card form-card home-module-card">
                    <div class="card-heading"><span class="card-icon">C</span><div><p class="eyebrow">Impact</p><h2>Classement écologique</h2></div></div>
                    <p>Suivez les contributions solidaires des agriculteurs du réseau.</p>
                    <a class="button" href="views/frontoffice/classement-eco.php">Voir le classement</a>
                </article>
            </section>
        <?php if ($currentUser && ($currentUser['role'] ?? '') === 'acheteur'): ?>
            <article class="card form-card" style="margin-top:20px;">
                <div class="card-heading"><span class="card-icon">↗</span><div><p class="eyebrow">Espace acheteur</p><h2>Suivre mes associations</h2></div></div>
                <p>Consultez les demandes, les besoins, les capacites et le statut de validation de vos associations.</p>
                <a class="button" href="views/backoffice/associations-acheteur.php">Ouvrir mon espace associations</a>
            </article>
        <?php elseif ($currentUser && ($currentUser['role'] ?? '') === 'agriculteur'): ?>
            <article class="card form-card" style="margin-top:20px;">
                <div class="card-heading"><span class="card-icon">↗</span><div><p class="eyebrow">Espace agriculteur</p><h2>Suivre mes dons</h2></div></div>
                <p>Retrouvez l'historique de vos propositions, leur statut et les dates de retrait et de consommation.</p>
                <a class="button" href="views/backoffice/dons-agriculteur.php">Ouvrir mon espace dons</a>
            </article>
        <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
