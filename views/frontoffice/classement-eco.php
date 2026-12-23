<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controller/UtilisateurController.php';

$controller = new UtilisateurController(Utilisateur::createWithDatabase());
$ranking = $controller->ecoRanking();
$currentUser = activeSessionUser();
$podium = array_slice($ranking, 0, 3);
$totalEcoPoints = 0.0;
$totalReputation = 0.0;
$currentUserRank = null;
foreach ($ranking as $farmer) {
    $totalEcoPoints += (float) $farmer['eco_points'];
    $totalReputation += (float) $farmer['reputation'];
    if ($currentUser
        && ($currentUser['role'] ?? '') === 'agriculteur'
        && (int) $currentUser['id'] === (int) $farmer['id']) {
        $currentUserRank = $farmer;
    }
}
$averageReputation = $ranking ? $totalReputation / count($ranking) : 0.0;
$bestEcoPoints = (float) ($ranking[0]['eco_points'] ?? 0);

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
    <title>Classement écologique | AgriLoop</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="freshcart-template.css">
    <link rel="stylesheet" href="agriloop-template.css">
    <link rel="stylesheet" href="classement-eco.css">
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
        <main class="content fo-main eco-main">
            <section class="eco-hero">
                <div class="eco-hero-copy">
                    <p class="eyebrow">Impact solidaire, impact mesurable</p>
                    <h1>Classement écologique</h1>
                    <p>Chaque kilogramme confirmé aide une association et fait progresser le score des agriculteurs engagés.</p>
                    <div class="eco-hero-actions">
                        <a class="button" href="don.php"><i class="bi bi-plus-circle" aria-hidden="true"></i> Proposer un don</a>
                        <a class="button secondary" href="association.php">Découvrir les associations</a>
                    </div>
                </div>
                <div class="eco-hero-emblem" aria-hidden="true">
                    <span class="eco-emblem-leaf"><i class="bi bi-leaf-fill"></i></span>
                    <strong><?= number_format($totalEcoPoints, 1, ',', ' ') ?></strong>
                    <span>EcoPoints générés</span>
                </div>
            </section>

            <?php if ($currentUser && ($currentUser['role'] ?? '') === 'agriculteur'): ?>
                <aside class="eco-personal-rank" aria-live="polite">
                    <span class="eco-personal-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                    <div>
                        <?php if ($currentUserRank): ?>
                            <strong>Votre position : #<?= (int) $currentUserRank['rang'] ?></strong>
                            <p><?= number_format((float) $currentUserRank['eco_points'], 1, ',', ' ') ?> EcoPoints · <?= number_format((float) $currentUserRank['reputation'], 1, ',', ' ') ?> % de réputation</p>
                        <?php else: ?>
                            <strong>Votre classement commence avec votre premier don suivi</strong>
                            <p>Un don confirmé, terminé ou annulé vous inscrira dans le classement.</p>
                        <?php endif; ?>
                    </div>
                    <a href="don.php">Contribuer <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </aside>
            <?php endif; ?>

            <section class="eco-summary-grid" aria-label="Statistiques du classement">
                <article class="eco-summary-card">
                    <span class="eco-summary-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                    <div><p>Agriculteurs classés</p><strong><?= count($ranking) ?></strong></div>
                </article>
                <article class="eco-summary-card">
                    <span class="eco-summary-icon eco-summary-icon--gold"><i class="bi bi-basket2" aria-hidden="true"></i></span>
                    <div><p>EcoPoints cumulés</p><strong><?= number_format($totalEcoPoints, 1, ',', ' ') ?></strong></div>
                </article>
                <article class="eco-summary-card">
                    <span class="eco-summary-icon eco-summary-icon--blue"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
                    <div><p>Réputation moyenne</p><strong><?= number_format($averageReputation, 1, ',', ' ') ?> %</strong></div>
                </article>
            </section>

            <section class="eco-podium-section" aria-labelledby="eco-podium-title">
                <div class="eco-section-heading">
                    <div><p class="eyebrow">Les plus engagés</p><h2 id="eco-podium-title">Le podium des contributeurs</h2></div>
                    <span class="eco-section-note">Score cumulé depuis l'inscription</span>
                </div>
                <?php if (!$podium): ?>
                    <div class="eco-empty-state">
                        <span><i class="bi bi-seedling" aria-hidden="true"></i></span>
                        <h3>Le classement attend ses premiers dons</h3>
                        <p>Dès qu'un agriculteur aura un don confirmé, terminé ou annulé, il apparaîtra ici.</p>
                        <a class="button" href="don.php">Être le premier à contribuer</a>
                    </div>
                <?php else: ?>
                    <div class="eco-podium-grid">
                        <?php foreach ($podium as $farmer): ?>
                            <?php
                                $rank = (int) $farmer['rang'];
                                $points = (float) $farmer['eco_points'];
                                $pointsPercent = $bestEcoPoints > 0
                                    ? min(100, max(0, (int) round(($points / $bestEcoPoints) * 100)))
                                    : 0;
                            ?>
                            <article class="eco-podium-card <?= $rank === 1 ? 'eco-podium-card--first' : '' ?>">
                                <div class="eco-podium-top">
                                    <span class="eco-rank-badge eco-rank-badge--<?= $rank ?>">
                                        <i class="bi <?= $rank === 1 ? 'bi-trophy-fill' : 'bi-award-fill' ?>" aria-hidden="true"></i>
                                        #<?= $rank ?>
                                    </span>
                                    <?php if ($rank === 1): ?><span class="eco-winner-label">Leader</span><?php endif; ?>
                                </div>
                                <h3><?= eEcoRanking($farmer['prenom'] . ' ' . $farmer['nom']) ?></h3>
                                <p class="eco-podium-points"><?= number_format($points, 1, ',', ' ') ?> <span>EcoPoints</span></p>
                                <div class="eco-progress-track" role="progressbar" aria-label="EcoPoints par rapport au premier" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pointsPercent ?>">
                                    <span style="width: <?= $pointsPercent ?>%"></span>
                                </div>
                                <div class="eco-podium-details">
                                    <?php $confirmedDonCount = (int) $farmer['dons_confirmes']; ?>
                                    <span><i class="bi bi-box2-heart" aria-hidden="true"></i> <?= $confirmedDonCount ?> don<?= $confirmedDonCount === 1 ? '' : 's' ?> validé<?= $confirmedDonCount === 1 ? '' : 's' ?></span>
                                    <span><i class="bi bi-stars" aria-hidden="true"></i> <?= number_format((float) $farmer['reputation'], 1, ',', ' ') ?> % réputation</span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="eco-ranking-section" aria-labelledby="eco-ranking-title">
                <div class="eco-section-heading">
                    <div><p class="eyebrow">Tous les participants</p><h2 id="eco-ranking-title">Classement complet</h2></div>
                    <span class="eco-section-note">Trié par EcoPoints, puis par réputation</span>
                </div>
                <?php if ($ranking): ?>
                    <div class="table-wrap eco-table-wrap">
                        <table class="eco-table">
                            <thead>
                            <tr><th>Rang</th><th>Agriculteur</th><th>EcoPoints</th><th>Dons validés</th><th>Dons annulés</th><th>Réputation</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($ranking as $farmer): ?>
                                <?php
                                    $points = (float) $farmer['eco_points'];
                                    $pointsPercent = $bestEcoPoints > 0
                                        ? min(100, max(0, (int) round(($points / $bestEcoPoints) * 100)))
                                        : 0;
                                    $isCurrentUser = $currentUser
                                        && ($currentUser['role'] ?? '') === 'agriculteur'
                                        && (int) $currentUser['id'] === (int) $farmer['id'];
                                ?>
                                <tr class="<?= $isCurrentUser ? 'eco-table-row--current' : '' ?>">
                                    <td><span class="eco-table-rank eco-table-rank--<?= min(3, (int) $farmer['rang']) ?>">#<?= (int) $farmer['rang'] ?></span></td>
                                    <td><strong><?= eEcoRanking($farmer['prenom'] . ' ' . $farmer['nom']) ?></strong><?php if ($isCurrentUser): ?><span class="eco-you-label">Vous</span><?php endif; ?></td>
                                    <td>
                                        <strong class="eco-table-points"><?= number_format($points, 1, ',', ' ') ?></strong>
                                        <div class="eco-progress-track eco-progress-track--small" role="progressbar" aria-label="EcoPoints par rapport au premier" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pointsPercent ?>"><span style="width: <?= $pointsPercent ?>%"></span></div>
                                    </td>
                                    <td><?= (int) $farmer['dons_confirmes'] ?></td>
                                    <td><?= (int) $farmer['dons_annules'] ?></td>
                                    <td><strong><?= number_format((float) $farmer['reputation'], 1, ',', ' ') ?> %</strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="eco-ranking-empty">Le tableau apparaîtra après le premier don confirmé, terminé ou annulé.</p>
                <?php endif; ?>
            </section>

            <aside class="eco-method-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <p><strong>Comment le score est calculé ?</strong> 1 kg confirmé ou remis vaut 1 EcoPoint. La réputation est le pourcentage de dons validés (confirmés ou remis) parmi les dons validés et annulés. Les propositions en attente et expirées ne sont pas comptabilisées.</p>
            </aside>
        </main>
    </div>
</div>
</body>
</html>
