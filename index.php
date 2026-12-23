<?php

declare(strict_types=1);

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
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="offres.php">Offres</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a href="avis.php">Avis</a>
            <?php if ($currentUser): ?>
                <a href="views/frontoffice/logout.php">Deconnexion (<?= htmlspecialchars($currentUser['role'], ENT_QUOTES, 'UTF-8') ?>)</a>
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
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a href="avis.php">Avis</a>
            <a href="signalement.php">Signaler un avis</a>
            <?php if ($currentUser): ?>
                <?php if (($currentUser['role'] ?? '') === 'administrateur'): ?>
                    <a href="views/backoffice/dashboard.php">Back-office</a>
                <?php endif; ?>
                <a href="views/frontoffice/profil.php">Mon profil</a>
                <a href="views/frontoffice/logout.php">Deconnexion</a>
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
                <p class="subtitle">Gestion des associations, des offres et des dons agricoles.</p>
            </div>
        </div>
        <section class="grid-layout home-feature-grid">
            <article class="card form-card">
                <div class="card-heading"><span class="card-icon">A</span><div><p class="eyebrow">Partenaires</p><h2>Associations</h2></div></div>
                <p>Découvrez les partenaires et suivez les demandes d’association.</p>
                <a class="button" href="views/frontoffice/association.php">Découvrir les associations</a>
            </article>
            <article class="card form-card">
                <div class="card-heading"><span class="card-icon">D</span><div><p class="eyebrow">Solidarité</p><h2>Dons</h2></div></div>
                <p>Proposez un don lié à une association et à une offre.</p>
                <a class="button" href="views/frontoffice/don.php">Proposer un don</a>
            </article>
            <article class="card form-card">
                <div class="card-heading"><span class="card-icon">O</span><div><p class="eyebrow">Marché local</p><h2>Offres</h2></div></div>
                <p>Consultez les offres agricoles disponibles sur la plateforme.</p>
                <a class="button" href="offres.php">Parcourir les offres</a>
            </article>
            <article class="card form-card">
                <div class="card-heading"><span class="card-icon">A</span><div><p class="eyebrow">Communauté</p><h2>Avis</h2></div></div>
                <p>Partagez votre expérience et consultez les retours de la communauté.</p>
                <a class="button" href="avis.php">Lire les avis</a>
            </article>
        </section>
        </main>
    </div>
</div>
</body>
</html>
