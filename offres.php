<?php

declare(strict_types=1);

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/Database.php';

$offers = Database::getConnexion()->query(
    "SELECT o.id, o.nom, COUNT(a.id) AS avis_count, AVG(a.note) AS note_moyenne
     FROM offre o
     LEFT JOIN avis a ON a.idOffre = o.id AND a.statut = 'publie'
     WHERE o.actif = 1
     GROUP BY o.id, o.nom
     ORDER BY o.nom ASC"
)->fetchAll();
$currentUser = $_SESSION['user'] ?? null;

function eOffers(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offres | AgriLoop</title>
    <link rel="stylesheet" href="views/frontoffice/styles.css">
    <link rel="stylesheet" href="views/frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="views/frontoffice/agriloop-template.css">
</head>
<body>
<div class="page page-wide">
    <header class="site-header">
        <a class="brand" href="index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a href="index.php">Accueil</a>
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a href="offres.php" aria-current="page">Offres</a>
            <a href="avis.php">Avis</a>
            <?php if ($currentUser): ?>
                <a href="views/frontoffice/logout.php">Deconnexion (<?= eOffers($currentUser['role']) ?>)</a>
            <?php else: ?>
                <a href="views/frontoffice/login.php">Connexion</a>
                <a href="views/frontoffice/register.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a href="index.php">Accueil</a>
            <a href="views/frontoffice/association.php">Associations</a>
            <a href="views/frontoffice/don.php">Dons</a>
            <a class="active" href="offres.php" aria-current="page">Offres</a>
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
                <p class="eyebrow">Catalogue AgriLoop</p>
                <h1>Offres disponibles</h1>
                <p class="subtitle">Les offres et leurs avis sont charges depuis la base de donnees.</p>
            </div>
        </div>
        <section class="grid-layout" aria-label="Liste des offres">
            <?php if (!$offers): ?>
                <article class="card"><p>Aucune offre active pour le moment.</p></article>
            <?php else: ?>
                <?php foreach ($offers as $offer): ?>
                    <article class="card form-card">
                        <div class="card-heading">
                            <span class="card-icon">O</span>
                            <div>
                                <p class="eyebrow">Offre agricole</p>
                                <h2><?= eOffers($offer['nom']) ?></h2>
                            </div>
                        </div>
                        <p>
                            <?= (int) $offer['avis_count'] ?> avis
                            <?php if ((int) $offer['avis_count'] > 0): ?>
                                · Note moyenne : <?= number_format((float) $offer['note_moyenne'], 1, ',', ' ') ?>/5
                            <?php endif; ?>
                        </p>
                        <a class="button" href="avis.php?offre=<?= (int) $offer['id'] ?>">Consulter ou laisser un avis</a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
    </div>
</div>
</body>
</html>
