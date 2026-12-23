<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/ReviewImageStorage.php';
require_once __DIR__ . '/../../controller/UtilisateurController.php';
require_once __DIR__ . '/../../model/Utilisateur.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

$pdo = Database::getConnexion();
$utilisateurController = new UtilisateurController(Utilisateur::createWithDatabase());
$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$errors = [];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Session invalide. Rechargez la page.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $reportId = (int) ($_POST['id'] ?? 0);
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($action === 'delete_all_reviews') {
            $adminStmt = $pdo->prepare(
                "SELECT id FROM utilisateur
                 WHERE id = :id AND role = 'administrateur' AND actif = 1"
            );
            $adminStmt->execute(['id' => $currentUserId]);
            if (!$adminStmt->fetchColumn()) {
                $errors[] = 'La session administrateur n’est plus valide.';
            } else {
                $imageNames = $pdo->query(
                    'SELECT image_path FROM avis WHERE image_path IS NOT NULL'
                )->fetchAll(PDO::FETCH_COLUMN);
                $stmt = $pdo->prepare('DELETE FROM avis');
                $stmt->execute();
                $deletedCount = $stmt->rowCount();
                $cleanupSucceeded = true;
                foreach ($imageNames as $imageName) {
                    $cleanupSucceeded = ReviewImageStorage::delete((string) $imageName) && $cleanupSucceeded;
                }
                $_SESSION['flash'] = [
                    'type' => $cleanupSucceeded ? 'success' : 'error',
                    'message' => $cleanupSucceeded
                        ? $deletedCount . ' avis supprimes avec leurs commentaires, reactions, signalements et images.'
                        : $deletedCount . ' avis supprimes, mais certaines images n’ont pas pu etre supprimees.',
                ];
                header('Location: signalements.php');
                exit;
            }
        } elseif ($action === 'block_user') {
            if ($userId <= 0) {
                $errors[] = 'Utilisateur invalide.';
            } else {
                $user = $utilisateurController->find($userId);
                if (!$user) {
                    $errors[] = 'Utilisateur introuvable.';
                } elseif ($user['role'] === 'administrateur') {
                    $errors[] = 'Un compte administrateur ne peut pas etre bloque depuis la moderation.';
                } else {
                    $result = $utilisateurController->deactivateByAdmin($userId, $currentUserId);
                    if ($result['success']) {
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Compte bloque.'];
                        header('Location: signalements.php');
                        exit;
                    }
                    $errors[] = $result['errors']['utilisateur'] ?? 'Blocage impossible.';
                }
            }
        } elseif ($action === 'delete_review') {
            if ($reviewId <= 0) {
                $errors[] = 'Avis invalide.';
            } else {
                $imageStmt = $pdo->prepare('SELECT image_path FROM avis WHERE id = :id');
                $imageStmt->execute(['id' => $reviewId]);
                $imageName = $imageStmt->fetchColumn();
                if ($imageName === false) {
                    $errors[] = 'Avis introuvable.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM avis WHERE id = :id');
                    $stmt->execute(['id' => $reviewId]);
                    $cleanupSucceeded = ReviewImageStorage::delete($imageName === null ? null : (string) $imageName);
                    $_SESSION['flash'] = [
                        'type' => $cleanupSucceeded ? 'success' : 'error',
                        'message' => $cleanupSucceeded
                            ? 'Avis supprime avec ses commentaires, reactions, signalements et son image.'
                            : 'Avis supprime, mais le fichier image n’a pas pu etre supprime.',
                    ];
                    header('Location: signalements.php');
                    exit;
                }
            }
        } elseif ($action === 'update_report' && $reportId > 0) {
            $reason = (string) ($_POST['motif'] ?? '');
            $description = trim((string) ($_POST['description'] ?? ''));
            if (!in_array($reason, ['spam', 'injurieux', 'faux', 'autre'], true)
                || mb_strlen($description) < 3 || mb_strlen($description) > 4000) {
                $errors[] = 'Motif ou description de signalement invalide.';
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE signalement SET motif = :motif, description = :description WHERE id = :id'
                );
                $stmt->execute([
                    'motif' => $reason,
                    'description' => $description,
                    'id' => $reportId,
                ]);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Signalement modifie.'];
                header('Location: signalements.php');
                exit;
            }
        } elseif ($action === 'delete_report' && $reportId > 0) {
            $stmt = $pdo->prepare('DELETE FROM signalement WHERE id = :id');
            $stmt->execute(['id' => $reportId]);
            if ($stmt->rowCount() === 0) {
                $errors[] = 'Signalement introuvable.';
            } else {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Signalement supprime.'];
                header('Location: signalements.php');
                exit;
            }
        } elseif ($action === 'status' && $reportId > 0) {
            $status = (string) ($_POST['statut'] ?? '');
            if (!in_array($status, ['attente', 'en_cours', 'traite', 'rejete'], true)) {
                $errors[] = 'Statut de signalement invalide.';
            } else {
                $stmt = $pdo->prepare('UPDATE signalement SET statut = :statut WHERE id = :id');
                $stmt->execute(['statut' => $status, 'id' => $reportId]);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Signalement mis a jour.'];
                header('Location: signalements.php');
                exit;
            }
        } elseif (in_array($action, ['hide', 'restore'], true) && $reportId > 0) {
            $stmt = $pdo->prepare('SELECT idAvis FROM signalement WHERE id = :id');
            $stmt->execute(['id' => $reportId]);
            $reviewId = $stmt->fetchColumn();
            if ($reviewId === false) {
                $errors[] = 'Signalement introuvable.';
            } else {
                $status = $action === 'hide' ? 'masque' : 'publie';
                $stmt = $pdo->prepare('UPDATE avis SET statut = :statut WHERE id = :id');
                $stmt->execute(['statut' => $status, 'id' => $reviewId]);
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => $action === 'hide' ? 'Avis masque.' : 'Avis republie.',
                ];
                header('Location: signalements.php');
                exit;
            }
        }
    }
}

$reportStatus = $_GET['report_status'] ?? '';
$reportStatus = is_string($reportStatus)
    && in_array($reportStatus, ['attente', 'en_cours', 'traite', 'rejete'], true)
    ? $reportStatus
    : '';
$reportSearch = $_GET['report_search'] ?? '';
$reportSearch = is_string($reportSearch) ? mb_substr(trim($reportSearch), 0, 100) : '';
$reportConditions = [];
$reportParams = [];
if ($reportStatus !== '') {
    $reportConditions[] = 's.statut = :report_status';
    $reportParams['report_status'] = $reportStatus;
}
if ($reportSearch !== '') {
    $reportSearchColumns = [
        's.motif',
        's.description',
        's.auteur',
        'a.titre',
        'a.commentaire',
        "COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(reviewer.prenom, ' ', reviewer.nom), 'Membre')",
        'o.nom',
    ];
    $searchConditions = [];
    foreach ($reportSearchColumns as $index => $column) {
        $parameter = 'report_search_' . $index;
        $searchConditions[] = $column . ' LIKE :' . $parameter;
        $reportParams[$parameter] = '%' . $reportSearch . '%';
    }
    $reportConditions[] = '(' . implode(' OR ', $searchConditions) . ')';
}
$reportWhere = $reportConditions ? ' WHERE ' . implode(' AND ', $reportConditions) : '';
$reportStmt = $pdo->prepare(
    "SELECT s.id, s.motif, s.description, s.auteur AS auteur_signalement,
            s.date_signalement, s.statut AS statut_signalement,
            a.id AS id_avis, a.titre, a.commentaire, a.image_path, a.statut AS statut_avis,
            a.idAuteur AS auteur_id, reviewer.role AS auteur_role, reviewer.actif AS auteur_actif,
            COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(reviewer.prenom, ' ', reviewer.nom), 'Membre') AS auteur_avis,
            o.nom AS offre
     FROM signalement s
     INNER JOIN avis a ON a.id = s.idAvis
     INNER JOIN offre o ON o.id = a.idOffre
     LEFT JOIN utilisateur reviewer ON reviewer.id = a.idAuteur
     $reportWhere
     ORDER BY s.date_signalement DESC, s.id DESC"
);
$reportStmt->execute($reportParams);
$reports = $reportStmt->fetchAll();

$reviewStatus = $_GET['review_status'] ?? '';
$reviewStatus = is_string($reviewStatus)
    && in_array($reviewStatus, ['publie', 'masque'], true)
    ? $reviewStatus
    : '';
$reviewSearch = $_GET['review_search'] ?? '';
$reviewSearch = is_string($reviewSearch) ? mb_substr(trim($reviewSearch), 0, 100) : '';
$reviewConditions = [];
$reviewParams = [];
if ($reviewStatus !== '') {
    $reviewConditions[] = 'a.statut = :review_status';
    $reviewParams['review_status'] = $reviewStatus;
}
if ($reviewSearch !== '') {
    $reviewSearchColumns = [
        'a.titre',
        'a.commentaire',
        "COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(reviewer.prenom, ' ', reviewer.nom), 'Membre')",
        'o.nom',
    ];
    $searchConditions = [];
    foreach ($reviewSearchColumns as $index => $column) {
        $parameter = 'review_search_' . $index;
        $searchConditions[] = $column . ' LIKE :' . $parameter;
        $reviewParams[$parameter] = '%' . $reviewSearch . '%';
    }
    $reviewConditions[] = '(' . implode(' OR ', $searchConditions) . ')';
}
$reviewWhere = $reviewConditions ? ' WHERE ' . implode(' AND ', $reviewConditions) : '';
$reviewStmt = $pdo->prepare(
    "SELECT a.id, a.titre, a.note, a.fraicheur, a.commentaire, a.image_path, a.statut, a.date_avis,
            a.idAuteur AS auteur_id, reviewer.role AS auteur_role, reviewer.actif AS auteur_actif,
            COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(reviewer.prenom, ' ', reviewer.nom), 'Membre') AS auteur,
            o.nom AS offre,
            (SELECT COUNT(*) FROM signalement s WHERE s.idAvis = a.id) AS signalements_count
     FROM avis a
     LEFT JOIN utilisateur reviewer ON reviewer.id = a.idAuteur
     INNER JOIN offre o ON o.id = a.idOffre
     $reviewWhere
     ORDER BY a.date_avis DESC, a.id DESC"
);
$reviewStmt->execute($reviewParams);
$reviews = $reviewStmt->fetchAll();

$exportType = $_GET['export'] ?? '';
if (is_string($exportType) && in_array($exportType, ['reports', 'reviews'], true)) {
    if ($exportType === 'reports') {
        $filename = 'agriloop-signalements-' . date('Ymd-His') . '.csv';
        $headers = [
            'ID signalement',
            'Date',
            'Statut',
            'Motif',
            'Auteur du signalement',
            'ID avis',
            'Titre de l’avis',
            'Auteur de l’avis',
            'Offre',
            'Description',
            'Contenu de l’avis',
        ];
        $csvRows = array_map(
            static fn(array $report): array => [
                $report['id'],
                $report['date_signalement'],
                $report['statut_signalement'],
                $report['motif'],
                $report['auteur_signalement'],
                $report['id_avis'],
                $report['titre'],
                $report['auteur_avis'],
                $report['offre'],
                $report['description'],
                $report['commentaire'],
            ],
            $reports
        );
    } else {
        $filename = 'agriloop-avis-' . date('Ymd-His') . '.csv';
        $headers = [
            'ID avis',
            'Titre',
            'Note',
            'Fraicheur',
            'Commentaire',
            'Date',
            'Statut',
            'Auteur',
            'Offre',
            'Nombre de signalements',
        ];
        $csvRows = array_map(
            static fn(array $review): array => [
                $review['id'],
                $review['titre'],
                $review['note'],
                $review['fraicheur'],
                $review['commentaire'],
                $review['date_avis'],
                $review['statut'],
                $review['auteur'],
                $review['offre'],
                $review['signalements_count'],
            ],
            $reviews
        );
    }

    $stream = fopen('php://output', 'wb');
    if ($stream === false) {
        throw new RuntimeException('Impossible de creer le fichier CSV de moderation.');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    if (fwrite($stream, "\xEF\xBB\xBF") === false) {
        throw new RuntimeException('Impossible d’ecrire le fichier CSV.');
    }
    if (fputcsv($stream, $headers, ',', '"', '\\') === false) {
        throw new RuntimeException('Impossible d’ecrire l’entete du fichier CSV.');
    }
    foreach ($csvRows as $row) {
        $safeRow = array_map(static function (mixed $value): string {
            $cell = (string) $value;
            if (preg_match('/^[\x00-\x20]*[=+\-@]/', $cell) === 1) {
                return "'" . $cell;
            }
            return $cell;
        }, $row);
        if (fputcsv($stream, $safeRow, ',', '"', '\\') === false) {
            throw new RuntimeException('Impossible d’ecrire les donnees du fichier CSV.');
        }
    }
    fclose($stream);
    exit;
}

$moderationStats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM avis) AS total_avis,
        (SELECT COUNT(*) FROM signalement) AS total_signalements,
        (SELECT COUNT(*) FROM signalement WHERE statut = 'attente') AS signalements_en_attente"
)->fetch();

function eReport(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Signalements | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark"></span><span>AgriLoop<small>Administration</small></span></a>
        <nav aria-label="Navigation du back-office">
            <p class="nav-title">Administration</p>
            <a class="admin-nav-link" href="dashboard.php">Tableau de bord</a>
            <a class="admin-nav-link" href="utilisateurs.php">Utilisateurs</a>
            <a class="admin-nav-link" href="associations.php">Associations</a>
            <a class="admin-nav-link" href="dons.php">Dons</a>
            <a class="admin-nav-link" href="offres.php">Offres et produits</a>
            <a class="admin-nav-link active" href="signalements.php">Avis et signalements</a>
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar moderation-topbar">
            <div>
                <p class="eyebrow">Moderation</p>
                <h1>Avis et signalements</h1>
            </div>
            <div class="moderation-header-actions">
                <a class="button secondary" href="../../avis.php">Voir les avis</a>
                <form method="post" onsubmit="return confirm('Supprimer definitivement tous les avis, quel que soit leur statut, ainsi que leurs commentaires, reactions, signalements et images ? Cette action est irreversible.');">
                    <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="delete_all_reviews">
                    <button class="button danger" type="submit">Supprimer tout l’historique des avis</button>
                </form>
            </div>
        </header>

        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eReport($flash['type']) ?>" role="status"><?= eReport($flash['message']) ?></div>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert error" role="alert"><?= eReport($error) ?></div>
            <?php endforeach; ?>

            <div class="stats-grid">
                <article class="stat-card"><p>Total des signalements</p><strong><?= (int) $moderationStats['total_signalements'] ?></strong></article>
                <article class="stat-card"><p>Signalements en attente</p><strong><?= (int) $moderationStats['signalements_en_attente'] ?></strong></article>
                <article class="stat-card"><p>Total des avis</p><strong><?= (int) $moderationStats['total_avis'] ?></strong></article>
            </div>

            <div class="moderation-section-heading">
                <h2>Signalements (<?= count($reports) ?> resultat(s) sur <?= (int) $moderationStats['total_signalements'] ?>)</h2>
                <form class="filter-form moderation-filter" method="get" role="search" aria-label="Filtrer les signalements">
                    <input type="hidden" name="review_search" value="<?= eReport($reviewSearch) ?>">
                    <input type="hidden" name="review_status" value="<?= eReport($reviewStatus) ?>">
                    <label for="report_search">Recherche</label>
                    <input id="report_search" name="report_search" type="search" maxlength="100" value="<?= eReport($reportSearch) ?>" placeholder="Avis, auteur, offre, motif...">
                    <label for="report_status">Statut</label>
                    <select id="report_status" name="report_status">
                        <option value="">Tous</option>
                        <?php foreach (['attente' => 'En attente', 'en_cours' => 'En cours', 'traite' => 'Traite', 'rejete' => 'Rejete'] as $value => $label): ?>
                            <option value="<?= eReport($value) ?>" <?= $reportStatus === $value ? 'selected' : '' ?>><?= eReport($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button secondary" type="submit">Filtrer</button>
                        <button class="button neutral" type="submit" name="export" value="reports">Exporter CSV</button>
                    <?php if ($reportSearch !== '' || $reportStatus !== ''): ?>
                        <a class="button neutral" href="signalements.php">Effacer</a>
                    <?php endif; ?>
                </form>
            </div>
            <?php if (!$reports): ?>
                <article class="card"><p>Aucun signalement ne correspond aux criteres de recherche.</p></article>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                    <article class="card" style="margin-bottom:20px;padding:24px;">
                        <div class="page-heading">
                            <div>
                                <p class="eyebrow">Signalement du <?= eReport($report['date_signalement']) ?> · <?= eReport($report['statut_signalement']) ?></p>
                                <h2><?= eReport($report['titre']) ?></h2>
                                <p class="subtitle"><?= eReport($report['offre']) ?> · Auteur : <?= eReport($report['auteur_avis']) ?></p>
                            </div>
                        </div>
                        <p><strong>Motif :</strong> <?= eReport($report['motif']) ?></p>
                        <p><strong>Description :</strong> <?= eReport($report['description']) ?></p>
                        <p><strong>Avis signale :</strong> <?= eReport($report['commentaire']) ?></p>
                        <?php if ($report['image_path']): ?>
                            <div class="post-image-frame">
                                <img class="post-image" src="../../uploads/avis/<?= eReport(rawurlencode($report['image_path'])) ?>" alt="Image jointe a l’avis" loading="lazy">
                            </div>
                        <?php endif; ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="update_report">
                            <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                            <label for="motif-<?= (int) $report['id'] ?>">Modifier le motif</label>
                            <select id="motif-<?= (int) $report['id'] ?>" name="motif" required>
                                <?php foreach (['spam' => 'Spam', 'injurieux' => 'Propos injurieux', 'faux' => 'Faux avis', 'autre' => 'Autre'] as $value => $label): ?>
                                    <option value="<?= eReport($value) ?>" <?= $report['motif'] === $value ? 'selected' : '' ?>><?= eReport($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="description-<?= (int) $report['id'] ?>">Modifier la description</label>
                            <textarea id="description-<?= (int) $report['id'] ?>" name="description" maxlength="4000" required><?= eReport($report['description']) ?></textarea>
                            <button class="button" type="submit">Enregistrer le signalement</button>
                        </form>
                        <div class="form-actions">
                            <?php if ((int) ($report['auteur_id'] ?? 0) > 0 && $report['auteur_role'] !== 'administrateur' && (int) $report['auteur_actif'] === 1): ?>
                                <form method="post" onsubmit="return confirm('Bloquer le compte de l’auteur de cet avis ?');">
                                    <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="block_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $report['auteur_id'] ?>">
                                    <button class="button danger" type="submit">Bloquer l’auteur</button>
                                </form>
                            <?php elseif ((int) ($report['auteur_id'] ?? 0) > 0 && (int) $report['auteur_actif'] === 0): ?>
                                <p class="subtitle">Compte de l’auteur déjà bloqué.</p>
                            <?php else: ?>
                                <p class="subtitle">Aucun compte utilisateur blocable n’est associé à cet auteur.</p>
                            <?php endif; ?>
                            <?php if ((int) ($report['auteur_id'] ?? 0) > 0): ?>
                                <a class="button secondary" href="fiche_utilisateur.php?user_id=<?= (int) $report['auteur_id'] ?>" target="_blank" rel="noopener">Exporter la fiche PDF</a>
                            <?php endif; ?>
                            <form method="post" class="form-grid">
                                <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                                <label for="statut-<?= (int) $report['id'] ?>">Traitement</label>
                                <select id="statut-<?= (int) $report['id'] ?>" name="statut">
                                    <?php foreach (['attente' => 'En attente', 'en_cours' => 'En cours', 'traite' => 'Traite', 'rejete' => 'Rejete'] as $value => $label): ?>
                                        <option value="<?= eReport($value) ?>" <?= $report['statut_signalement'] === $value ? 'selected' : '' ?>><?= eReport($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button" type="submit">Enregistrer</button>
                            </form>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                                <?php if ($report['statut_avis'] === 'publie'): ?>
                                    <input type="hidden" name="action" value="hide">
                                    <button class="button danger" type="submit">Masquer l’avis</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="restore">
                                    <button class="button secondary" type="submit">Republier l’avis</button>
                                <?php endif; ?>
                            </form>
                            <form method="post" onsubmit="return confirm('Supprimer ce signalement ?');">
                            <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete_report">
                            <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                            <button class="button danger" type="submit">Supprimer le signalement</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="moderation-section-heading">
                <h2>Avis (<?= count($reviews) ?> resultat(s) sur <?= (int) $moderationStats['total_avis'] ?>)</h2>
                <form class="filter-form moderation-filter" method="get" role="search" aria-label="Filtrer les avis">
                    <input type="hidden" name="report_search" value="<?= eReport($reportSearch) ?>">
                    <input type="hidden" name="report_status" value="<?= eReport($reportStatus) ?>">
                    <label for="review_search">Recherche</label>
                    <input id="review_search" name="review_search" type="search" maxlength="100" value="<?= eReport($reviewSearch) ?>" placeholder="Titre, auteur, offre...">
                    <label for="review_status">Statut</label>
                    <select id="review_status" name="review_status">
                        <option value="">Tous</option>
                        <option value="publie" <?= $reviewStatus === 'publie' ? 'selected' : '' ?>>Publie</option>
                        <option value="masque" <?= $reviewStatus === 'masque' ? 'selected' : '' ?>>Masque</option>
                    </select>
                    <button class="button secondary" type="submit">Filtrer</button>
                    <button class="button neutral" type="submit" name="export" value="reviews">Exporter CSV</button>
                    <?php if ($reviewSearch !== '' || $reviewStatus !== ''): ?>
                        <a class="button neutral" href="signalements.php">Effacer</a>
                    <?php endif; ?>
                </form>
            </div>
            <?php if (!$reviews): ?>
                <article class="card"><p>Aucun avis ne correspond aux criteres de recherche.</p></article>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <article class="card" style="margin-bottom:20px;padding:24px;">
                        <div class="page-heading">
                            <div>
                                <p class="eyebrow"><?= eReport($review['offre']) ?> · <?= eReport($review['date_avis']) ?> · <?= eReport($review['statut']) ?></p>
                                <h2><?= eReport($review['titre']) ?></h2>
                                <p class="subtitle">Auteur : <?= eReport($review['auteur']) ?> · Signalements : <?= (int) $review['signalements_count'] ?></p>
                            </div>
                        </div>
                        <p><?= eReport($review['commentaire']) ?></p>
                        <?php if ($review['image_path']): ?>
                            <div class="post-image-frame">
                                <img class="post-image" src="../../uploads/avis/<?= eReport(rawurlencode($review['image_path'])) ?>" alt="Image jointe a l’avis" loading="lazy">
                            </div>
                        <?php endif; ?>
                        <div class="form-actions">
                            <?php if ((int) ($review['auteur_id'] ?? 0) > 0 && $review['auteur_role'] !== 'administrateur' && (int) $review['auteur_actif'] === 1): ?>
                                <form method="post" onsubmit="return confirm('Bloquer le compte de cet auteur ?');">
                                    <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="block_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $review['auteur_id'] ?>">
                                    <button class="button danger" type="submit">Bloquer l’auteur</button>
                                </form>
                            <?php elseif ((int) ($review['auteur_id'] ?? 0) > 0 && (int) $review['auteur_actif'] === 0): ?>
                                <p class="subtitle">Compte de l’auteur déjà bloqué.</p>
                            <?php else: ?>
                                <p class="subtitle">Aucun compte utilisateur blocable n’est associé à cet auteur.</p>
                            <?php endif; ?>
                            <?php if ((int) ($review['auteur_id'] ?? 0) > 0): ?>
                                <a class="button secondary" href="fiche_utilisateur.php?user_id=<?= (int) $review['auteur_id'] ?>" target="_blank" rel="noopener">Exporter la fiche PDF</a>
                            <?php endif; ?>
                            <form method="post" onsubmit="return confirm('Supprimer définitivement cet avis, ses commentaires, réactions et signalements ?');">
                                <input type="hidden" name="csrf_token" value="<?= eReport($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete_review">
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <button class="button danger" type="submit">Supprimer l’avis</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
