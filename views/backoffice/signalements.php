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

$reports = $pdo->query(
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
     ORDER BY s.date_signalement DESC, s.id DESC"
)->fetchAll();
$reviews = $pdo->query(
    "SELECT a.id, a.titre, a.commentaire, a.image_path, a.statut, a.date_avis,
            a.idAuteur AS auteur_id, reviewer.role AS auteur_role, reviewer.actif AS auteur_actif,
            COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(reviewer.prenom, ' ', reviewer.nom), 'Membre') AS auteur,
            o.nom AS offre,
            (SELECT COUNT(*) FROM signalement s WHERE s.idAvis = a.id) AS signalements_count
     FROM avis a
     LEFT JOIN utilisateur reviewer ON reviewer.id = a.idAuteur
     INNER JOIN offre o ON o.id = a.idOffre
     ORDER BY a.date_avis DESC, a.id DESC"
)->fetchAll();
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

            <h2>Signalements (<?= (int) $moderationStats['total_signalements'] ?>)</h2>
            <?php if (!$reports): ?>
                <article class="card"><p>Aucun signalement enregistre.</p></article>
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

            <h2>Tous les avis (<?= count($reviews) ?>)</h2>
            <?php if (!$reviews): ?>
                <article class="card"><p>Aucun avis enregistre.</p></article>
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
