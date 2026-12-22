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
require_once __DIR__ . '/../../controller/DonController.php';

$associationController = new AssociationController(Association::createWithDatabase());
$donController = new DonController(Don::createWithDatabase());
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
    } elseif ((string) ($_POST['action'] ?? '') === 'rate') {
        $result = $donController->rateDonor($userId, $_POST);
        $_SESSION['flash'] = $result['success']
            ? ['type' => 'success', 'message' => 'Votre evaluation du donateur a ete enregistree.']
            : ['type' => 'error', 'message' => $result['errors']['rating'] ?? 'Evaluation impossible.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Action non autorisee.'];
    }

    header('Location: associations-acheteur.php');
    exit;
}

$filters = $associationController->normalizeFilters($_GET);
$donController->expirePending();
$associations = $associationController->forUser($userId, $filters);
$stats = $associationController->statistics($filters, $userId);
$donOffers = $donController->offersForBuyer($userId);
$leaderboard = array_slice($donController->donorLeaderboard(), 0, 5);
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
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css?v=20261222-4">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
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
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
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
                    <div><h2>Meilleurs donateurs</h2><p class="subtitle">Score sur 100 : 60 % note moyenne apres retrait + 40 % quantite remise, comparee au meilleur donateur.</p></div>
                </div>
                <div class="donor-ranking-grid">
                    <?php if (!$leaderboard): ?>
                        <article class="stat-card"><p>Le classement apparaitra apres le premier retrait termine.</p></article>
                    <?php endif; ?>
                    <?php foreach ($leaderboard as $rank => $donor): ?>
                        <?php $score = (float) $donor['score']; ?>
                        <article class="stat-card donor-score-card">
                            <div class="donor-score-head">
                                <span class="donor-rank-bubble <?= $rank === 0 ? 'is-top-rank' : '' ?>"><i class="bi bi-trophy-fill" aria-hidden="true"></i> #<?= $rank + 1 ?></span>
                                <p><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= eBuyerAssociations($donor['ville']) ?></p>
                            </div>
                            <strong><?= eBuyerAssociations($donor['prenom'] . ' ' . $donor['nom']) ?></strong>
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
                    <div><h2>Dons proposes a mes associations</h2><p class="subtitle">La carte n est visible qu au proprietaire de l association. La distance affichee est a vol d oiseau. OpenStreetMap recoit les coordonnees lorsque la carte ou l itineraire est demande.</p></div>
                </div>
                <div class="donation-offer-grid">
                    <?php if (!$donOffers): ?>
                        <article class="stat-card"><p>Aucun don en cours ou retire pour vos associations.</p></article>
                    <?php endif; ?>
                    <?php foreach ($donOffers as $offer): ?>
                        <?php
                            $donorCoordinates = LocationCoordinates::parse(
                                $offer['donor_latitude'],
                                $offer['donor_longitude']
                            );
                            $associationCoordinates = LocationCoordinates::parse(
                                $offer['association_latitude'],
                                $offer['association_longitude']
                            );
                            $mapPayload = [
                                'donor' => [
                                    'latitude' => $donorCoordinates['latitude'],
                                    'longitude' => $donorCoordinates['longitude'],
                                    'label' => $offer['donor_prenom'] . ' ' . $offer['donor_nom'] . ' · ' . $offer['donor_ville'],
                                ],
                                'association' => [
                                    'latitude' => $associationCoordinates['latitude'],
                                    'longitude' => $associationCoordinates['longitude'],
                                    'label' => $offer['association_nom'] . ' · ' . $offer['association_ville'],
                                ],
                            ];
                            $mapJson = json_encode($mapPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        ?>
                        <article class="card donation-offer-card">
                            <div class="card-heading">
                                <span class="card-icon"><i class="bi bi-box2-heart" aria-hidden="true"></i></span>
                                <div>
                                    <p class="eyebrow"><?= eBuyerAssociations($offer['association_nom']) ?></p>
                                    <h3><?= eBuyerAssociations($offer['produit']) ?> · <?= number_format((float) $offer['quantite'], 1, ',', ' ') ?> kg</h3>
                                    <p class="subtitle">Don de <?= eBuyerAssociations($offer['donor_prenom'] . ' ' . $offer['donor_nom']) ?> · <?= eBuyerAssociations($offer['donor_ville']) ?></p>
                                </div>
                            </div>
                            <p><span class="status <?= eBuyerAssociations($offer['statut']) ?>"><?= eBuyerAssociations(str_replace('_', ' ', $offer['statut'])) ?></span> · Retrait <?= eBuyerAssociations(date('d/m/Y', strtotime($offer['date_retrait']))) ?></p>
                            <p class="subtitle">
                                Note donateur : <?= number_format((float) $offer['donor_average_rating'], 1, ',', ' ') ?>/5
                                (<?= (int) $offer['donor_rating_count'] ?> avis)
                                <?php if ($offer['distance_km'] !== null): ?>
                                    · Distance directe : <?= number_format((float) $offer['distance_km'], 1, ',', ' ') ?> km
                                <?php endif; ?>
                            </p>
                            <button class="button secondary" type="button" data-map-load hidden>Afficher la carte</button>
                            <div class="donation-map" data-donation-map="<?= eBuyerAssociations($mapJson ?: '{}') ?>" role="region" aria-label="Carte du donateur et de l'association" hidden></div>
                            <p class="map-status subtitle" data-map-status aria-live="polite">La carte n'est pas chargee. Vos coordonnees ne sont envoyees a OpenStreetMap qu'a l'affichage de la carte ou de l'itineraire.</p>
                            <a class="button secondary map-directions" data-directions-link target="_blank" rel="noopener noreferrer" hidden>Ouvrir l'itineraire OpenStreetMap</a>
                            <?php if ($offer['statut'] === 'termine'): ?>
                                <form class="donor-rating-form" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= eBuyerAssociations($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="rate">
                                    <input type="hidden" name="id_don" value="<?= (int) $offer['id'] ?>">
                                    <label for="rating-<?= (int) $offer['id'] ?>">Votre note apres retrait</label>
                                    <select id="rating-<?= (int) $offer['id'] ?>" name="note" required>
                                        <option value="">Choisir</option>
                                        <?php for ($note = 5; $note >= 1; $note--): ?>
                                            <option value="<?= $note ?>" <?= (int) ($offer['my_rating'] ?? 0) === $note ? 'selected' : '' ?>><?= $note ?> / 5 etoiles</option>
                                        <?php endfor; ?>
                                    </select>
                                    <button class="button secondary" type="submit">Enregistrer la note</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head filter-panel-head">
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
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span><p>Associations filtrees</p></div><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><p>Actives</p></div><strong><?= (int) ($stats['actives'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><p>En attente</p></div><strong><?= (int) ($stats['en_attente'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--rose"><i class="bi bi-pause-circle" aria-hidden="true"></i></span><p>Inactives</p></div><strong><?= (int) ($stats['inactives'] ?? 0) ?></strong></article>
                <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-bullseye" aria-hidden="true"></i></span><p>Objectifs mensuels cumules</p></div><strong><?= number_format((float) ($stats['objectif_total_kg'] ?? 0), 1, ',', ' ') ?> kg</strong></article>
            </div>

            <?php if (!$associations): ?>
                <section class="admin-panel">
                    <div class="admin-panel-head"><div><h2>Aucune association correspondante</h2><p class="subtitle">Ajustez les filtres ou enregistrez une association.</p></div></div>
                    <div style="padding:20px;"><a class="button" href="../frontoffice/association.php">Creer une demande</a></div>
                </section>
            <?php endif; ?>

            <?php foreach ($associations as $association): ?>
                <?php
                    $imageFilename = (string) ($association['image_path'] ?? '');
                    $imageUrl = ImageStorage::isValidFilename($imageFilename)
                        ? '../../uploads/associations/' . rawurlencode($imageFilename)
                        : null;
                    $goal = (float) $association['objectif_mensuel_kg'];
                    $goalReceived = (float) $association['objectif_mensuel_recu_kg'];
                    $goalPercent = $goal > 0 ? (int) round(($goalReceived / $goal) * 100) : 0;
                    $goalBar = min(100, max(0, $goalPercent));
                    $capacity = (float) $association['capacite_kg'];
                    $capacityUsed = (float) $association['capacite_mensuelle_utilisee_kg'];
                    $capacityRemaining = max(0, $capacity - $capacityUsed);
                    $capacityPercent = $capacity > 0 ? (int) round(($capacityUsed / $capacity) * 100) : 0;
                    $capacityBar = min(100, max(0, $capacityPercent));
                    $need = (float) $association['quantite_demandee_kg'];
                    $needReceived = (float) $association['quantite_recue_kg'];
                    $needPercent = $need > 0 ? (int) round(($needReceived / $need) * 100) : 0;
                    $needBar = min(100, max(0, $needPercent));
                ?>
                <section class="admin-panel" style="margin-bottom:20px;">
                    <div class="admin-panel-head">
                        <div>
                            <div class="association-panel-identity">
                                <?php if ($imageUrl !== null): ?>
                                    <img class="association-panel-photo" src="<?= eBuyerAssociations($imageUrl) ?>" alt="Photo de <?= eBuyerAssociations($association['nom']) ?>">
                                <?php else: ?>
                                    <span class="association-panel-photo association-panel-photo--placeholder"><i class="bi bi-house-heart" aria-hidden="true"></i></span>
                                <?php endif; ?>
                                <h2><?= eBuyerAssociations($association['nom']) ?></h2>
                            </div>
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
                            <div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-bullseye" aria-hidden="true"></i></span><p>Objectif mensuel · <?= date('m/Y') ?></p></div>
                            <strong><?= $goal > 0 ? number_format($goalPercent, 0, ',', ' ') . ' %' : 'Non defini' ?></strong>
                            <small><?= number_format($goalReceived, 1, ',', ' ') ?> / <?= number_format($goal, 1, ',', ' ') ?> kg confirmes</small>
                            <?php if ($goal > 0): ?><div class="association-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $goalBar ?>"><span style="width: <?= $goalBar ?>%"></span></div><?php endif; ?>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-speedometer2" aria-hidden="true"></i></span><p>Capacite mensuelle</p></div>
                            <strong><?= number_format($capacityRemaining, 1, ',', ' ') ?> kg</strong>
                            <?php if ($capacity <= 0): ?>
                                <small>Definissez une capacite positive pour permettre la reception de dons.</small>
                            <?php else: ?>
                                <small>restants · <?= number_format($capacityUsed, 1, ',', ' ') ?> / <?= number_format($capacity, 1, ',', ' ') ?> kg utilises</small>
                                <div class="association-progress association-progress--amber" role="progressbar" aria-label="Capacite mensuelle utilisee" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $capacityBar ?>"><span style="width: <?= $capacityBar ?>%"></span></div>
                                <small><?= $capacityPercent ?> % de la capacite utilisee</small>
                            <?php endif; ?>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card-head"><span class="stat-icon"><i class="bi bi-basket" aria-hidden="true"></i></span><p>Produit demande</p></div>
                            <strong><?= eBuyerAssociations($association['produit_demande'] ?: 'Non defini') ?></strong>
                            <small><?= $need > 0 ? number_format($needReceived, 1, ',', ' ') . ' / ' . number_format($need, 1, ',', ' ') . ' kg recus' : 'Besoin non defini' ?></small>
                            <?php if ($need > 0): ?>
                                <div class="association-progress association-progress--blue" role="progressbar" aria-label="Besoin produit recu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $needBar ?>"><span style="width: <?= $needBar ?>%"></span></div>
                                <small><?= $needPercent ?> % du besoin recu</small>
                            <?php endif; ?>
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
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../assets/donation-maps.js"></script>
</body>
</html>
