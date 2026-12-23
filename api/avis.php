<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/ReviewImageStorage.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function repondreAvis(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lireCorpsAvis(): array
{
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (stripos($contentType, 'multipart/form-data') === 0) {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 6000000) {
            repondreAvis(413, ['success' => false, 'error' => 'La requete est trop volumineuse.']);
        }
        $data = $_POST;
        $data['_image'] = $_FILES['image'] ?? null;
        return $data;
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 1500000) {
        repondreAvis(413, ['success' => false, 'error' => 'La requete est trop volumineuse.']);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        repondreAvis(400, ['success' => false, 'error' => 'Requete JSON invalide.']);
    }
    return $data;
}

function utilisateurConnecte(PDO $pdo): array
{
    $sessionUser = $_SESSION['user'] ?? null;
    $id = (int) ($sessionUser['id'] ?? 0);
    if ($id <= 0) {
        repondreAvis(401, ['success' => false, 'error' => 'Connectez-vous pour effectuer cette action.']);
    }

    $stmt = $pdo->prepare(
        'SELECT id, nom, prenom, actif, role FROM utilisateur WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();
    if (!$user || (int) $user['actif'] !== 1) {
        repondreAvis(401, ['success' => false, 'error' => 'Votre compte est desactive.']);
    }
    return $user;
}

function verifierCsrfAvis(array $data): void
{
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        repondreAvis(403, ['success' => false, 'error' => 'Session expiree. Rechargez la page.']);
    }
}

function entierAvis(mixed $value, int $min, int $max): ?int
{
    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    if ($filtered === false || $filtered < $min || $filtered > $max) {
        return null;
    }
    return $filtered;
}

function texteAvis(mixed $value, int $maximum): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    $text = trim((string) $value);
    return mb_strlen($text) <= $maximum ? $text : '';
}

function compteurAvis(mixed $value): int
{
    $count = filter_var($value, FILTER_VALIDATE_INT);
    return $count === false ? 0 : min(1000000, max(0, $count));
}

function nomUtilisateurAvis(array $user): string
{
    return trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
}

function auteurEstBloque(PDO $pdo, int $userId, ?int $authorId): bool
{
    if ($authorId === null || $authorId <= 0) {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1 FROM utilisateur_blocage
         WHERE idUtilisateur = :user_id AND idUtilisateurBloque = :blocked_user_id'
    );
    $stmt->execute([
        'user_id' => $userId,
        'blocked_user_id' => $authorId,
    ]);
    return $stmt->fetchColumn() !== false;
}

function obtenirEtatAvis(PDO $pdo): array
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $sessionUserId = (int) ($_SESSION['user']['id'] ?? 0);
    $currentUser = null;
    if ($sessionUserId > 0) {
        $userStmt = $pdo->prepare(
            'SELECT id, nom, prenom, actif, role FROM utilisateur WHERE id = :id'
        );
        $userStmt->execute(['id' => $sessionUserId]);
        $user = $userStmt->fetch();
        if ($user && (int) $user['actif'] === 1) {
            $currentUser = [
                'id' => (int) $user['id'],
                'name' => nomUtilisateurAvis($user),
                'isAdmin' => $user['role'] === 'administrateur',
            ];
        }
    }
    $isAdmin = $currentUser !== null && $currentUser['isAdmin'];

    $blockedUsers = [];
    $blockedUserIds = [];
    if ($currentUser !== null) {
        $blockedStmt = $pdo->prepare(
            'SELECT u.id, u.nom, u.prenom
             FROM utilisateur_blocage b
             INNER JOIN utilisateur u ON u.id = b.idUtilisateurBloque
             WHERE b.idUtilisateur = :user_id
             ORDER BY u.prenom ASC, u.nom ASC'
        );
        $blockedStmt->execute(['user_id' => $currentUser['id']]);
        foreach ($blockedStmt->fetchAll() as $blockedUser) {
            $blockedId = (int) $blockedUser['id'];
            $blockedUserIds[$blockedId] = true;
            $blockedUsers[] = [
                'id' => $blockedId,
                'name' => nomUtilisateurAvis($blockedUser),
            ];
        }
    }

    $savedReviewIds = [];
    if ($currentUser !== null) {
        $savedStmt = $pdo->prepare(
            'SELECT idAvis FROM avis_enregistre
             WHERE idUtilisateur = :user_id
             ORDER BY created_at DESC, idAvis DESC'
        );
        $savedStmt->execute(['user_id' => $currentUser['id']]);
        $savedReviewIds = array_map(
            static fn(mixed $reviewId): string => (string) $reviewId,
            $savedStmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    $offers = $pdo->query(
        'SELECT id, nom FROM offre WHERE actif = 1 ORDER BY nom ASC'
    )->fetchAll();

    $reviews = $pdo->query(
        "SELECT a.id, a.idAuteur AS id_auteur, a.idOffre AS offre_id,
                a.titre, a.note, a.fraicheur, a.commentaire, a.date_avis, a.image_path,
                COALESCE(NULLIF(a.auteur_affiche, ''), CONCAT(u.prenom, ' ', u.nom), 'Membre') AS auteur,
                o.nom AS offre, likes_importes, votes_positifs_importes, votes_negatifs_importes
         FROM avis a
         LEFT JOIN utilisateur u ON u.id = a.idAuteur
         INNER JOIN offre o ON o.id = a.idOffre
         WHERE a.statut = 'publie'
         ORDER BY a.date_avis DESC, a.id DESC"
    )->fetchAll();

    $reviews = array_values(array_filter(
        $reviews,
        static fn(array $review): bool => !isset($blockedUserIds[(int) ($review['id_auteur'] ?? 0)])
    ));
    $reviewIds = array_map(static fn(array $review): int => (int) $review['id'], $reviews);
    $reviewMap = [];
    foreach ($reviews as $review) {
        $id = (int) $review['id'];
        $authorId = (int) ($review['id_auteur'] ?? 0);
        $reviewMap[$id] = [
            'id' => (string) $id,
            'canEdit' => $currentUser !== null
                && ($isAdmin || (int) $review['id_auteur'] === $currentUser['id']),
            'canReport' => $currentUser !== null
                && (int) $review['id_auteur'] !== $currentUser['id'],
            'canBlock' => $currentUser !== null
                && $authorId > 0
                && $authorId !== $currentUser['id'],
            'blockUserId' => $currentUser !== null
                && $authorId > 0
                && $authorId !== $currentUser['id']
                ? $authorId
                : null,
            'auteur' => (string) $review['auteur'],
            'offre' => (string) $review['offre'],
            'offreId' => (int) $review['offre_id'],
            'titre' => (string) $review['titre'],
            'note' => (int) $review['note'],
            'fraicheur' => (int) $review['fraicheur'],
            'commentaire' => (string) $review['commentaire'],
            'date' => (string) $review['date_avis'],
            'image' => $review['image_path'] === null
                ? null
                : 'uploads/avis/' . rawurlencode((string) $review['image_path']),
            'likes' => (int) $review['likes_importes'],
            'upvotes' => (int) $review['votes_positifs_importes'],
            'downvotes' => (int) $review['votes_negatifs_importes'],
            'liked' => false,
            'vote' => null,
            'comments' => [],
        ];
    }

    if ($reviewIds) {
        $reactionRows = $pdo->query(
            'SELECT idAvis,
                    SUM(aime = 1) AS likes,
                    SUM(vote = \'up\') AS upvotes,
                    SUM(vote = \'down\') AS downvotes
             FROM avis_reaction
             GROUP BY idAvis'
        )->fetchAll();
        foreach ($reactionRows as $reaction) {
            $id = (int) $reaction['idAvis'];
            if (isset($reviewMap[$id])) {
                $reviewMap[$id]['likes'] += (int) $reaction['likes'];
                $reviewMap[$id]['upvotes'] += (int) $reaction['upvotes'];
                $reviewMap[$id]['downvotes'] += (int) $reaction['downvotes'];
            }
        }

        if ($currentUser !== null) {
            $reactionStmt = $pdo->prepare(
                'SELECT idAvis, aime, vote FROM avis_reaction WHERE idAuteur = :id'
            );
            $reactionStmt->execute(['id' => $currentUser['id']]);
            foreach ($reactionStmt->fetchAll() as $reaction) {
                $id = (int) $reaction['idAvis'];
                if (isset($reviewMap[$id])) {
                    $reviewMap[$id]['liked'] = (bool) $reaction['aime'];
                    $reviewMap[$id]['vote'] = $reaction['vote'];
                }
            }
        }

        $comments = $pdo->query(
            "SELECT c.id, c.idAvis, c.idAuteur AS id_auteur, c.texte,
                    COALESCE(NULLIF(c.auteur_affiche, ''), CONCAT(u.prenom, ' ', u.nom), 'Membre') AS auteur
             FROM avis_commentaire c
             LEFT JOIN utilisateur u ON u.id = c.idAuteur
             INNER JOIN avis a ON a.id = c.idAvis
             WHERE a.statut = 'publie'
             ORDER BY c.id ASC"
        )->fetchAll();
        foreach ($comments as $comment) {
            $id = (int) $comment['idAvis'];
            if (isset($reviewMap[$id])
                && !isset($blockedUserIds[(int) ($comment['id_auteur'] ?? 0)])) {
                $reviewMap[$id]['comments'][] = [
                    'id' => (int) $comment['id'],
                    'auteur' => (string) $comment['auteur'],
                    'texte' => (string) $comment['texte'],
                    'canEdit' => $currentUser !== null
                        && ($isAdmin || (int) $comment['id_auteur'] === $currentUser['id']),
                ];
            }
        }
    }

    $reports = [];
    if ($currentUser !== null) {
        $reportSql = "SELECT s.id, s.idAvis, s.idAuteur, s.motif, s.description, s.statut,
                             s.date_signalement, a.titre AS avis_titre
                      FROM signalement s
                      INNER JOIN avis a ON a.id = s.idAvis";
        $reportParams = [];
        if (!$isAdmin) {
            $reportSql .= ' WHERE s.idAuteur = :user_id';
            $reportParams['user_id'] = $currentUser['id'];
        }
        $reportSql .= ' ORDER BY s.date_signalement DESC, s.id DESC';
        $reportStmt = $pdo->prepare($reportSql);
        $reportStmt->execute($reportParams);
        foreach ($reportStmt->fetchAll() as $report) {
            $reports[] = [
                'id' => (int) $report['id'],
                'reviewId' => (int) $report['idAvis'],
                'reporterId' => (int) ($report['idAuteur'] ?? 0),
                'title' => (string) $report['avis_titre'],
                'motif' => (string) $report['motif'],
                'description' => (string) $report['description'],
                'statut' => (string) $report['statut'],
                'date' => (string) $report['date_signalement'],
                'canEdit' => $isAdmin || $report['statut'] === 'attente',
            ];
        }
    }

    return [
        'success' => true,
        'csrfToken' => $_SESSION['csrf_token'],
        'authenticated' => $currentUser !== null,
        'user' => $currentUser,
        'reports' => $reports,
        'blockedUsers' => $blockedUsers,
        'savedReviewIds' => $savedReviewIds,
        'offers' => array_map(
            static fn(array $offer): array => [
                'id' => (int) $offer['id'],
                'name' => (string) $offer['nom'],
            ],
            $offers
        ),
        'posts' => array_values($reviewMap),
    ];
}

function importerAnciennesDonnees(PDO $pdo, array $data, array $user): array
{
    $posts = $data['posts'] ?? [];
    $reports = $data['reports'] ?? [];
    $sourceId = (string) ($data['sourceId'] ?? '');
    if (!is_array($posts) || !is_array($reports) || count($posts) > 100 || count($reports) > 500) {
        repondreAvis(400, ['success' => false, 'error' => 'Les donnees a importer sont invalides ou trop nombreuses.']);
    }
    if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $sourceId)) {
        repondreAvis(400, ['success' => false, 'error' => 'Identifiant d’import invalide.']);
    }

    $nameToOffer = $pdo->prepare('SELECT id FROM offre WHERE nom = :nom LIMIT 1');
    $insertOffer = $pdo->prepare('INSERT IGNORE INTO offre (nom) VALUES (:nom)');
    $reviewByLegacyId = $pdo->prepare(
        'SELECT id FROM avis WHERE legacy_source = :source_id AND legacy_id = :legacy_id'
    );
    $insertReview = $pdo->prepare(
        "INSERT INTO avis
         (titre, note, fraicheur, commentaire, date_avis, statut, idOffre, idAuteur,
          auteur_affiche, legacy_source, legacy_id, likes_importes, votes_positifs_importes, votes_negatifs_importes)
         VALUES
         (:titre, :note, :fraicheur, :commentaire, :date_avis, 'publie', :offer_id, NULL,
          :author, :source_id, :legacy_id, :likes, :upvotes, :downvotes)"
    );
    $insertComment = $pdo->prepare(
        'INSERT IGNORE INTO avis_commentaire
         (idAvis, idAuteur, texte, auteur_affiche, legacy_source, legacy_id)
         VALUES (:review_id, NULL, :texte, :author, :source_id, :legacy_id)'
    );
    $reviewIds = [];
    $importedPosts = 0;
    $importedComments = 0;

    foreach ($posts as $post) {
        if (!is_array($post)) {
            continue;
        }
        $legacyId = texteAvis($post['id'] ?? '', 191);
        $title = texteAvis($post['titre'] ?? '', 150);
        $commentary = texteAvis($post['commentaire'] ?? '', 4000);
        $offerName = texteAvis($post['offre'] ?? '', 100);
        $rating = entierAvis($post['note'] ?? null, 1, 5);
        $freshness = entierAvis($post['fraicheur'] ?? null, 0, 5);
        if ($legacyId === '' || $title === '' || $commentary === '' || $offerName === ''
            || $rating === null || $freshness === null) {
            continue;
        }

        $nameToOffer->execute(['nom' => $offerName]);
        $offerId = $nameToOffer->fetchColumn();
        if ($offerId === false) {
            $insertOffer->execute(['nom' => $offerName]);
            $nameToOffer->execute(['nom' => $offerName]);
            $offerId = $nameToOffer->fetchColumn();
        }
        if ($offerId === false) {
            continue;
        }

        $reviewByLegacyId->execute(['source_id' => $sourceId, 'legacy_id' => $legacyId]);
        $existingReviewId = $reviewByLegacyId->fetchColumn();
        if ($existingReviewId !== false) {
            $reviewIds[$legacyId] = (int) $existingReviewId;
            continue;
        }

        $author = texteAvis($post['auteur'] ?? '', 120);
        if ($author === '' || strtolower($author) === 'vous') {
            $author = nomUtilisateurAvis($user);
        }
        $likes = compteurAvis($post['likes'] ?? 0);
        $upvotes = compteurAvis($post['upvotes'] ?? 0);
        $downvotes = compteurAvis($post['downvotes'] ?? 0);

        $date = (string) ($post['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || strtotime($date) === false
            || date('Y-m-d', strtotime($date)) !== $date) {
            $date = date('Y-m-d');
        }

        $insertReview->execute([
            'titre' => $title,
            'note' => $rating,
            'fraicheur' => $freshness,
            'commentaire' => $commentary,
            'date_avis' => $date,
            'offer_id' => $offerId,
            'author' => $author,
            'source_id' => $sourceId,
            'legacy_id' => $legacyId,
            'likes' => $likes,
            'upvotes' => $upvotes,
            'downvotes' => $downvotes,
        ]);
        $reviewId = (int) $pdo->lastInsertId();
        $reviewIds[$legacyId] = $reviewId;
        $importedPosts++;

        $comments = $post['comments'] ?? [];
        if (!is_array($comments)) {
            continue;
        }
        foreach (array_slice($comments, 0, 200) as $index => $comment) {
            if (!is_array($comment)) {
                continue;
            }
            $text = texteAvis($comment['texte'] ?? '', 2000);
            if ($text === '') {
                continue;
            }
            $commentAuthor = texteAvis($comment['auteur'] ?? '', 120);
            if ($commentAuthor === '' || strtolower($commentAuthor) === 'vous') {
                $commentAuthor = nomUtilisateurAvis($user);
            }
            $insertComment->execute([
                'review_id' => $reviewId,
                'texte' => $text,
                'author' => $commentAuthor,
                'source_id' => $sourceId,
                'legacy_id' => hash('sha256', $legacyId . ':comment:' . $index),
            ]);
            $importedComments += $insertComment->rowCount();
        }
    }

    $insertReport = $pdo->prepare(
        'INSERT IGNORE INTO signalement
         (motif, description, auteur, date_signalement, statut, idAvis, idAuteur, legacy_source, legacy_id)
         VALUES (:motif, :description, :author, :date, :status, :review_id, NULL, :source_id, :legacy_id)'
    );
    $importedReports = 0;
    foreach ($reports as $report) {
        if (!is_array($report)) {
            continue;
        }
        $legacyId = texteAvis($report['id'] ?? '', 191);
        $oldReviewId = texteAvis($report['avisId'] ?? '', 191);
        $reason = (string) ($report['motif'] ?? '');
        $description = texteAvis($report['description'] ?? '', 4000);
        if ($legacyId === '' || $description === ''
            || !in_array($reason, ['spam', 'injurieux', 'faux', 'autre'], true)) {
            continue;
        }
        $reviewId = $reviewIds[$oldReviewId] ?? null;
        if ($reviewId === null) {
            $reviewByLegacyId->execute(['source_id' => $sourceId, 'legacy_id' => $oldReviewId]);
            $foundReviewId = $reviewByLegacyId->fetchColumn();
            $reviewId = $foundReviewId === false ? null : (int) $foundReviewId;
        }
        if ($reviewId === null) {
            continue;
        }

        $date = (string) ($report['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || strtotime($date) === false
            || date('Y-m-d', strtotime($date)) !== $date) {
            $date = date('Y-m-d');
        }
        $insertReport->execute([
            'motif' => $reason,
            'description' => $description,
            'author' => nomUtilisateurAvis($user),
            'date' => $date,
            'status' => 'attente',
            'review_id' => $reviewId,
            'source_id' => $sourceId,
            'legacy_id' => $legacyId,
        ]);
        $importedReports += $insertReport->rowCount();
    }

    return [
        'posts' => $importedPosts,
        'comments' => $importedComments,
        'reports' => $importedReports,
    ];
}

try {
    $pdo = Database::getConnexion();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (($_GET['action'] ?? '') !== 'state') {
            repondreAvis(404, ['success' => false, 'error' => 'Action inconnue.']);
        }
        repondreAvis(200, obtenirEtatAvis($pdo));
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        repondreAvis(405, ['success' => false, 'error' => 'Methode non autorisee.']);
    }

    $data = lireCorpsAvis();
    verifierCsrfAvis($data);
    $user = utilisateurConnecte($pdo);
    $action = (string) ($data['action'] ?? '');

    if ($action === 'block_user' || $action === 'unblock_user') {
        $blockedUserId = entierAvis($data['userId'] ?? null, 1, PHP_INT_MAX);
        if ($blockedUserId === null || $blockedUserId === (int) $user['id']) {
            repondreAvis(422, ['success' => false, 'error' => 'Utilisateur a bloquer invalide.']);
        }
        $targetUser = $pdo->prepare('SELECT id FROM utilisateur WHERE id = :id');
        $targetUser->execute(['id' => $blockedUserId]);
        if (!$targetUser->fetchColumn()) {
            repondreAvis(404, ['success' => false, 'error' => 'Cet utilisateur est introuvable.']);
        }

        if ($action === 'block_user') {
            $stmt = $pdo->prepare(
                'INSERT INTO utilisateur_blocage (idUtilisateur, idUtilisateurBloque)
                 VALUES (:user_id, :blocked_user_id)
                 ON DUPLICATE KEY UPDATE created_at = created_at'
            );
            $stmt->execute([
                'user_id' => $user['id'],
                'blocked_user_id' => $blockedUserId,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'DELETE FROM utilisateur_blocage
                 WHERE idUtilisateur = :user_id AND idUtilisateurBloque = :blocked_user_id'
            );
            $stmt->execute([
                'user_id' => $user['id'],
                'blocked_user_id' => $blockedUserId,
            ]);
        }
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'save_review' || $action === 'unsave_review') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        if ($reviewId === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Avis invalide.']);
        }

        if ($action === 'save_review') {
            $review = $pdo->prepare(
                "SELECT idAuteur FROM avis WHERE id = :id AND statut = 'publie'"
            );
            $review->execute(['id' => $reviewId]);
            $reviewData = $review->fetch();
            if (!$reviewData) {
                repondreAvis(404, ['success' => false, 'error' => 'Cet avis n’est pas disponible.']);
            }
            if (auteurEstBloque($pdo, (int) $user['id'], $reviewData['idAuteur'] === null
                ? null
                : (int) $reviewData['idAuteur'])) {
                repondreAvis(403, ['success' => false, 'error' => 'Vous avez bloque l’auteur de cet avis.']);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO avis_enregistre (idUtilisateur, idAvis)
                 VALUES (:user_id, :review_id)
                 ON DUPLICATE KEY UPDATE created_at = created_at'
            );
            $stmt->execute([
                'user_id' => $user['id'],
                'review_id' => $reviewId,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'DELETE FROM avis_enregistre
                 WHERE idUtilisateur = :user_id AND idAvis = :review_id'
            );
            $stmt->execute([
                'user_id' => $user['id'],
                'review_id' => $reviewId,
            ]);
        }
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'create_review') {
        $offerId = entierAvis($data['offerId'] ?? null, 1, PHP_INT_MAX);
        $title = texteAvis($data['titre'] ?? '', 150);
        $commentary = texteAvis($data['commentaire'] ?? '', 4000);
        $rating = entierAvis($data['note'] ?? null, 1, 5);
        $freshness = entierAvis($data['fraicheur'] ?? null, 0, 5);
        if ($offerId === null || $title === '' || $commentary === ''
            || $rating === null || $freshness === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Completez correctement tous les champs de l’avis.']);
        }
        $offer = $pdo->prepare('SELECT id FROM offre WHERE id = :id AND actif = 1');
        $offer->execute(['id' => $offerId]);
        if (!$offer->fetchColumn()) {
            repondreAvis(422, ['success' => false, 'error' => 'Cette offre n’est plus disponible.']);
        }
        $imageUpload = $data['_image'] ?? null;
        if ($imageUpload !== null && !is_array($imageUpload)) {
            repondreAvis(422, ['success' => false, 'error' => 'Le fichier image est invalide.']);
        }
        try {
            $imageName = ReviewImageStorage::save($imageUpload);
        } catch (InvalidArgumentException $exception) {
            repondreAvis(422, ['success' => false, 'error' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            error_log('Erreur stockage image avis: ' . $exception->getMessage());
            repondreAvis(500, ['success' => false, 'error' => 'Impossible d’enregistrer l’image.']);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO avis
             (titre, note, fraicheur, commentaire, date_avis, statut, idOffre, idAuteur, auteur_affiche, image_path)
             VALUES (:titre, :note, :fraicheur, :commentaire, CURRENT_DATE, 'publie', :offer_id, :user_id, :author, :image_path)"
        );
        try {
            $stmt->execute([
                'titre' => $title,
                'note' => $rating,
                'fraicheur' => $freshness,
                'commentaire' => $commentary,
                'offer_id' => $offerId,
                'user_id' => $user['id'],
                'author' => nomUtilisateurAvis($user),
                'image_path' => $imageName,
            ]);
        } catch (PDOException $exception) {
            ReviewImageStorage::delete($imageName);
            throw $exception;
        }
        repondreAvis(201, ['success' => true]);
    }

    if ($action === 'update_review') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        $title = texteAvis($data['titre'] ?? '', 150);
        $commentary = texteAvis($data['commentaire'] ?? '', 4000);
        $rating = entierAvis($data['note'] ?? null, 1, 5);
        $freshness = entierAvis($data['fraicheur'] ?? null, 0, 5);
        if ($reviewId === null || $title === '' || $commentary === ''
            || $rating === null || $freshness === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Completez correctement tous les champs de l’avis.']);
        }

        $reviewStmt = $pdo->prepare('SELECT idAuteur, statut FROM avis WHERE id = :id');
        $reviewStmt->execute(['id' => $reviewId]);
        $review = $reviewStmt->fetch();
        if (!$review) {
            repondreAvis(404, ['success' => false, 'error' => 'Cet avis est introuvable.']);
        }
        $isAdmin = $user['role'] === 'administrateur';
        if (!$isAdmin && ((int) $review['idAuteur'] !== (int) $user['id']
            || $review['statut'] !== 'publie')) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous ne pouvez modifier que vos avis publies.']);
        }

        $stmt = $pdo->prepare(
            'UPDATE avis SET titre = :titre, note = :note, fraicheur = :fraicheur,
             commentaire = :commentaire WHERE id = :id'
        );
        $stmt->execute([
            'titre' => $title,
            'note' => $rating,
            'fraicheur' => $freshness,
            'commentaire' => $commentary,
            'id' => $reviewId,
        ]);
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'delete_review') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        if ($reviewId === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Avis invalide.']);
        }

        $reviewStmt = $pdo->prepare('SELECT idAuteur, statut, image_path FROM avis WHERE id = :id');
        $reviewStmt->execute(['id' => $reviewId]);
        $review = $reviewStmt->fetch();
        if (!$review) {
            repondreAvis(404, ['success' => false, 'error' => 'Cet avis est introuvable.']);
        }
        $isAdmin = $user['role'] === 'administrateur';
        if (!$isAdmin && ((int) $review['idAuteur'] !== (int) $user['id']
            || $review['statut'] !== 'publie')) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous ne pouvez supprimer que vos avis publies.']);
        }

        $stmt = $pdo->prepare('DELETE FROM avis WHERE id = :id');
        $stmt->execute(['id' => $reviewId]);
        repondreAvis(200, [
            'success' => true,
            'imageCleanupFailed' => !ReviewImageStorage::delete($review['image_path']),
        ]);
    }

    if ($action === 'add_comment') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        $text = texteAvis($data['texte'] ?? '', 2000);
        if ($reviewId === null || $text === '') {
            repondreAvis(422, ['success' => false, 'error' => 'Le commentaire est invalide.']);
        }
        $review = $pdo->prepare("SELECT id, idAuteur FROM avis WHERE id = :id AND statut = 'publie'");
        $review->execute(['id' => $reviewId]);
        $reviewData = $review->fetch();
        if (!$reviewData) {
            repondreAvis(404, ['success' => false, 'error' => 'Cet avis est introuvable.']);
        }
        if (auteurEstBloque($pdo, (int) $user['id'], $reviewData['idAuteur'] === null
            ? null
            : (int) $reviewData['idAuteur'])) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous avez bloque l’auteur de ce contenu.']);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO avis_commentaire (idAvis, idAuteur, texte, auteur_affiche)
             VALUES (:review_id, :user_id, :text, :author)'
        );
        $stmt->execute([
            'review_id' => $reviewId,
            'user_id' => $user['id'],
            'text' => $text,
            'author' => nomUtilisateurAvis($user),
        ]);
        repondreAvis(201, ['success' => true]);
    }

    if ($action === 'update_comment' || $action === 'delete_comment') {
        $commentId = entierAvis($data['commentId'] ?? null, 1, PHP_INT_MAX);
        if ($commentId === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Commentaire invalide.']);
        }

        $commentStmt = $pdo->prepare(
            'SELECT c.idAuteur, a.statut AS avis_statut
             FROM avis_commentaire c
             INNER JOIN avis a ON a.id = c.idAvis
             WHERE c.id = :id'
        );
        $commentStmt->execute(['id' => $commentId]);
        $comment = $commentStmt->fetch();
        if (!$comment) {
            repondreAvis(404, ['success' => false, 'error' => 'Ce commentaire est introuvable.']);
        }
        $isAdmin = $user['role'] === 'administrateur';
        if (!$isAdmin && ((int) $comment['idAuteur'] !== (int) $user['id']
            || $comment['avis_statut'] !== 'publie')) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous ne pouvez modifier que vos commentaires sur des avis publies.']);
        }

        if ($action === 'update_comment') {
            $text = texteAvis($data['texte'] ?? '', 2000);
            if ($text === '') {
                repondreAvis(422, ['success' => false, 'error' => 'Le commentaire est invalide.']);
            }
            $stmt = $pdo->prepare('UPDATE avis_commentaire SET texte = :texte WHERE id = :id');
            $stmt->execute(['texte' => $text, 'id' => $commentId]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM avis_commentaire WHERE id = :id');
            $stmt->execute(['id' => $commentId]);
        }
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'react') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        $type = (string) ($data['type'] ?? '');
        if ($reviewId === null || !in_array($type, ['like', 'up', 'down'], true)) {
            repondreAvis(422, ['success' => false, 'error' => 'Reaction invalide.']);
        }
        $review = $pdo->prepare("SELECT id, idAuteur FROM avis WHERE id = :id AND statut = 'publie'");
        $review->execute(['id' => $reviewId]);
        $reviewData = $review->fetch();
        if (!$reviewData) {
            repondreAvis(404, ['success' => false, 'error' => 'Cet avis est introuvable.']);
        }
        if (auteurEstBloque($pdo, (int) $user['id'], $reviewData['idAuteur'] === null
            ? null
            : (int) $reviewData['idAuteur'])) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous avez bloque l’auteur de ce contenu.']);
        }
        if ($type === 'like') {
            $sql = 'INSERT INTO avis_reaction (idAvis, idAuteur, aime, vote)
                    VALUES (:review_id, :user_id, 1, NULL)
                    ON DUPLICATE KEY UPDATE aime = 1 - aime';
            $params = [
                'review_id' => $reviewId,
                'user_id' => $user['id'],
            ];
        } else {
            $sql = 'INSERT INTO avis_reaction (idAvis, idAuteur, aime, vote)
                    VALUES (:review_id, :user_id, 0, :vote)
                    ON DUPLICATE KEY UPDATE vote = IF(vote = VALUES(vote), NULL, VALUES(vote))';
            $params = [
                'review_id' => $reviewId,
                'user_id' => $user['id'],
                'vote' => $type,
            ];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'report') {
        $reviewId = entierAvis($data['reviewId'] ?? null, 1, PHP_INT_MAX);
        $reason = (string) ($data['motif'] ?? '');
        $description = texteAvis($data['description'] ?? '', 4000);
        if ($reviewId === null || !in_array($reason, ['spam', 'injurieux', 'faux', 'autre'], true)
            || mb_strlen($description) < 3) {
            repondreAvis(422, ['success' => false, 'error' => 'Completez correctement tous les champs du signalement.']);
        }
        $pdo->beginTransaction();
        try {
            $review = $pdo->prepare(
                "SELECT id, idAuteur FROM avis WHERE id = :id AND statut = 'publie' FOR UPDATE"
            );
            $review->execute(['id' => $reviewId]);
            $reviewData = $review->fetch();
            if (!$reviewData) {
                $pdo->rollBack();
                repondreAvis(404, ['success' => false, 'error' => 'Cet avis est introuvable.']);
            }
            if ((int) ($reviewData['idAuteur'] ?? 0) === (int) $user['id']) {
                $pdo->rollBack();
                repondreAvis(403, ['success' => false, 'error' => 'Vous ne pouvez pas signaler votre propre avis.']);
            }
            if (auteurEstBloque($pdo, (int) $user['id'], $reviewData['idAuteur'] === null
                ? null
                : (int) $reviewData['idAuteur'])) {
                $pdo->rollBack();
                repondreAvis(403, ['success' => false, 'error' => 'Vous avez bloque l’auteur de cet avis.']);
            }
            $existingReport = $pdo->prepare(
                'SELECT id FROM signalement WHERE idAvis = :review_id AND idAuteur = :user_id LIMIT 1'
            );
            $existingReport->execute([
                'review_id' => $reviewId,
                'user_id' => $user['id'],
            ]);
            if ($existingReport->fetchColumn()) {
                $pdo->rollBack();
                repondreAvis(409, ['success' => false, 'error' => 'Vous avez déjà signalé cet avis.']);
            }
            $stmt = $pdo->prepare(
                "INSERT INTO signalement
                 (motif, description, auteur, date_signalement, statut, idAvis, idAuteur)
                 VALUES (:motif, :description, :author, CURRENT_DATE, 'attente', :review_id, :user_id)"
            );
            $stmt->execute([
                'motif' => $reason,
                'description' => $description,
                'author' => nomUtilisateurAvis($user),
                'review_id' => $reviewId,
                'user_id' => $user['id'],
            ]);
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        repondreAvis(201, ['success' => true]);
    }

    if ($action === 'update_report' || $action === 'delete_report') {
        $reportId = entierAvis($data['reportId'] ?? null, 1, PHP_INT_MAX);
        if ($reportId === null) {
            repondreAvis(422, ['success' => false, 'error' => 'Signalement invalide.']);
        }

        $reportStmt = $pdo->prepare('SELECT idAuteur, statut FROM signalement WHERE id = :id');
        $reportStmt->execute(['id' => $reportId]);
        $report = $reportStmt->fetch();
        if (!$report) {
            repondreAvis(404, ['success' => false, 'error' => 'Ce signalement est introuvable.']);
        }
        $isAdmin = $user['role'] === 'administrateur';
        if (!$isAdmin && ((int) $report['idAuteur'] !== (int) $user['id']
            || $report['statut'] !== 'attente')) {
            repondreAvis(403, ['success' => false, 'error' => 'Vous ne pouvez modifier que vos signalements en attente.']);
        }

        if ($action === 'update_report') {
            $reason = (string) ($data['motif'] ?? '');
            $description = texteAvis($data['description'] ?? '', 4000);
            if (!in_array($reason, ['spam', 'injurieux', 'faux', 'autre'], true)
                || mb_strlen($description) < 3) {
                repondreAvis(422, ['success' => false, 'error' => 'Completez correctement tous les champs du signalement.']);
            }
            $stmt = $pdo->prepare(
                'UPDATE signalement SET motif = :motif, description = :description WHERE id = :id'
            );
            $stmt->execute([
                'motif' => $reason,
                'description' => $description,
                'id' => $reportId,
            ]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM signalement WHERE id = :id');
            $stmt->execute(['id' => $reportId]);
        }
        repondreAvis(200, ['success' => true]);
    }

    if ($action === 'import_legacy') {
        $result = importerAnciennesDonnees($pdo, $data, $user);
        repondreAvis(200, ['success' => true, 'imported' => $result]);
    }

    repondreAvis(404, ['success' => false, 'error' => 'Action inconnue.']);
} catch (PDOException $exception) {
    error_log('Erreur API avis: ' . $exception->getMessage());
    repondreAvis(500, ['success' => false, 'error' => 'Une erreur base de donnees est survenue.']);
}

