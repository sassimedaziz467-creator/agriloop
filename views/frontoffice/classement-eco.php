<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controller/UtilisateurController.php';

$controller = new UtilisateurController(Utilisateur::createWithDatabase());
$ranking = $controller->ecoRanking();
$currentUser = activeSessionUser();

function eEcoRanking(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eco-ranking | AgriLoop</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="freshcart-template.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <a class="brand" href="../../index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav" aria-label="Navigation utilisateur">
            <a href="../../index.php">Accueil</a>
            <a href="don.php">Dons</a>
            <a href="classement-eco.php" aria-current="page">Eco-ranking</a>
            <?php if ($currentUser): ?>
                <a href="profil.php">Mon profil</a>
                <a href="logout.php">Deconnexion</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
                <a href="register.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>
    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a href="../../index.php">Accueil</a>
            <a href="association.php">Associations</a>
            <a href="don.php">Dons</a>
            <a class="active" href="classement-eco.php">Classement écologique</a>
            <?php if ($currentUser): ?>
                <a href="profil.php">Mon profil</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
            <?php endif; ?>
        </aside>
        <main class="content fo-main">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">Contribution des agriculteurs</p>
                    <h1>Eco-ranking</h1>
                    <p class="subtitle">Classement par EcoPoints décroissants, puis par réputation.</p>
                </div>
            </div>
            <div class="alert" role="note">
                1 EcoPoint est attribué par kilogramme de don confirmé. La réputation correspond au pourcentage de dons confirmés parmi les dons confirmés ou annulés; les dons en attente ne sont pas comptés. Le classement commence lorsqu'un agriculteur a au moins un don confirmé ou annulé.
            </div>
            <section class="admin-panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Rang</th>
                            <th>Agriculteur</th>
                            <th>EcoPoints</th>
                            <th>Dons confirmés</th>
                            <th>Dons annulés</th>
                            <th>Réputation</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$ranking): ?>
                            <tr><td colspan="6" class="empty">Aucun agriculteur dans le classement pour le moment.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($ranking as $farmer): ?>
                            <tr>
                                <td><strong>#<?= (int) $farmer['rang'] ?></strong></td>
                                <td><?= eEcoRanking($farmer['prenom'] . ' ' . $farmer['nom']) ?></td>
                                <td><?= number_format((float) $farmer['eco_points'], 1, ',', ' ') ?></td>
                                <td><?= (int) $farmer['dons_confirmes'] ?></td>
                                <td><?= (int) $farmer['dons_annules'] ?></td>
                                <td><?= number_format((float) $farmer['reputation'], 1, ',', ' ') ?> %</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>
</body>
</html>
