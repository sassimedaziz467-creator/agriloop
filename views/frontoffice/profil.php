<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../../controller/UtilisateurController.php';
require_once __DIR__ . '/../../model/Utilisateur.php';

$controller = new UtilisateurController(Utilisateur::createWithDatabase());
$id = (int) $currentUser['id'];
$user = $controller->find($id);
$errors = [];
$editing = (string) ($_GET['edit'] ?? '') === '1';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors['csrf'] = 'Session invalide. Rechargez la page.';
        $editing = true;
    } elseif ((string) ($_POST['action'] ?? '') === 'update_profile') {
        $result = $controller->updateProfile(
            $id,
            $_POST,
            $_FILES['profile_file'] ?? null,
            isset($_POST['remove_profile_file'])
        );
        if ($result['success']) {
            $updated = $controller->find($id);
            if ($updated) {
                $_SESSION['user']['nom'] = $updated['nom'];
                $_SESSION['user']['prenom'] = $updated['prenom'];
                $_SESSION['user']['email'] = $updated['email'];
            }
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre profil a ete modifie.'];
            header('Location: profil.php');
            exit;
        }
        $errors = $result['errors'];
        $editing = true;
    } elseif ((string) ($_POST['action'] ?? '') === 'deactivate') {
        $result = $controller->deactivateSelf($id, (string) $currentUser['role']);
        if ($result['success']) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre compte a ete desactive. Vous pouvez vous reconnecter en contactant l administrateur.'];
            header('Location: login.php');
            exit;
        }
        $errors = $result['errors'];
    } else {
        $errors['action'] = 'Action non autorisee.';
    }
}

if ((string) ($_GET['download'] ?? '') === '1') {
    $filename = (string) ($user['profile_file_path'] ?? '');
    if (!ProfileFileStorage::isPdfFilename($filename)) {
        http_response_code(404);
        exit('Document de profil introuvable.');
    }
    $filePath = ProfileFileStorage::path($filename);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit('Document de profil introuvable.');
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="document-profil.pdf"');
    header('Content-Length: ' . (string) filesize($filePath));
    header('Cache-Control: private, no-store');
    readfile($filePath);
    exit;
}

$formValues = $user ?? [];
if ($editing && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nom', 'prenom', 'email', 'telephone', 'ville'] as $field) {
        $formValues[$field] = (string) ($_POST[$field] ?? $formValues[$field] ?? '');
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function eProfil(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon profil | AgriLoop</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="freshcart-template.css">
    <link rel="stylesheet" href="agriloop-template.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <a class="brand" href="../../index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav">
            <a href="../../index.php">Accueil</a>
            <a class="active" href="profil.php" aria-current="page">Mon profil</a>
            <a href="logout.php">Deconnexion</a>
        </nav>
    </header>
    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a href="../../index.php">Accueil</a>
            <a href="association.php">Associations</a>
            <a href="don.php">Dons</a>
            <?php if (($user['role'] ?? '') === 'acheteur'): ?>
                <a href="../backoffice/associations-acheteur.php">Mes associations</a>
            <?php elseif (($user['role'] ?? '') === 'agriculteur'): ?>
                <a href="../backoffice/dons-agriculteur.php">Mes dons</a>
            <?php endif; ?>
            <a class="active" href="profil.php">Mon profil</a>
            <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?>
                <a href="../backoffice/dashboard.php">Back-office</a>
            <?php endif; ?>
        </aside>
        <main class="content fo-main">
            <div class="page-heading"><div><p class="eyebrow">Compte personnel</p><h1>Mon profil</h1><p class="subtitle">Consultez vos informations, mettez-les a jour et gerez votre compte.</p></div></div>
            <?php if ($flash): ?><div class="alert <?= eProfil($flash['type']) ?>" role="status"><?= eProfil($flash['message']) ?></div><?php endif; ?>
            <?php foreach (['csrf', 'action', 'profil', 'profile_file'] as $errorKey): ?>
                <?php if (isset($errors[$errorKey])): ?><div class="alert error" role="alert"><?= eProfil($errors[$errorKey]) ?></div><?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$user): ?>
                <div class="alert error">Compte introuvable.</div>
            <?php elseif ($editing): ?>
                <article class="card" style="max-width:900px;padding:24px;">
                    <div class="card-heading"><span class="card-icon"><i class="bi bi-person-gear" aria-hidden="true"></i></span><div><p class="eyebrow">Informations personnelles</p><h2>Modifier mon profil</h2></div></div>
                    <form class="form-grid" method="post" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= eProfil($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" maxlength="100" required value="<?= eProfil($formValues['nom'] ?? '') ?>"><?php if (isset($errors['nom'])): ?><small class="field-error"><?= eProfil($errors['nom']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="prenom">Prenom *</label><input id="prenom" name="prenom" maxlength="100" required value="<?= eProfil($formValues['prenom'] ?? '') ?>"><?php if (isset($errors['prenom'])): ?><small class="field-error"><?= eProfil($errors['prenom']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="email">Email *</label><input id="email" name="email" type="email" maxlength="180" required value="<?= eProfil($formValues['email'] ?? '') ?>"><?php if (isset($errors['email'])): ?><small class="field-error"><?= eProfil($errors['email']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="telephone">Telephone *</label><input id="telephone" name="telephone" type="tel" maxlength="30" required value="<?= eProfil($formValues['telephone'] ?? '') ?>"><?php if (isset($errors['telephone'])): ?><small class="field-error"><?= eProfil($errors['telephone']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="ville">Ville *</label><input id="ville" name="ville" maxlength="100" required value="<?= eProfil($formValues['ville'] ?? '') ?>"><?php if (isset($errors['ville'])): ?><small class="field-error"><?= eProfil($errors['ville']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="role">Role</label><input id="role" value="<?= eProfil($user['role']) ?>" disabled></div>
                        <div class="field field-full">
                            <label for="profile_file">Photo de profil ou document PDF</label>
                            <?php
                                $profileFilename = (string) ($user['profile_file_path'] ?? '');
                                $hasProfileFile = ProfileFileStorage::isValidFilename($profileFilename);
                            ?>
                            <?php if ($hasProfileFile && ProfileFileStorage::isImageFilename($profileFilename)): ?>
                                <img class="association-form-photo" src="../../uploads/profiles/<?= rawurlencode($profileFilename) ?>" alt="Photo de profil actuelle">
                            <?php elseif ($hasProfileFile && ProfileFileStorage::isPdfFilename($profileFilename)): ?>
                                <p><a href="profil.php?download=1">Telecharger mon document PDF actuel</a></p>
                            <?php endif; ?>
                            <input id="profile_file" name="profile_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
                            <small class="subtitle">JPG, PNG, WEBP ou PDF · 5 Mo maximum.</small>
                            <?php if ($hasProfileFile): ?><label class="checkbox-field"><input type="checkbox" name="remove_profile_file" value="1"> Supprimer le fichier actuel</label><?php endif; ?>
                            <?php if (isset($errors['profile_file'])): ?><small class="field-error"><?= eProfil($errors['profile_file']) ?></small><?php endif; ?>
                        </div>
                        <div class="field"><label for="mot_de_passe">Nouveau mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" autocomplete="new-password"><?php if (isset($errors['mot_de_passe'])): ?><small class="field-error"><?= eProfil($errors['mot_de_passe']) ?></small><?php endif; ?></div>
                        <div class="field"><label for="mot_de_passe_confirmation">Confirmation</label><input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password" minlength="8" autocomplete="new-password"><?php if (isset($errors['mot_de_passe_confirmation'])): ?><small class="field-error"><?= eProfil($errors['mot_de_passe_confirmation']) ?></small><?php endif; ?></div>
                        <div class="form-actions field-full">
                            <a class="button neutral" href="profil.php">Annuler</a>
                            <button type="submit" class="button">Enregistrer mon profil</button>
                        </div>
                    </form>
                </article>
            <?php else: ?>
                <?php
                    $profileFilename = (string) ($user['profile_file_path'] ?? '');
                    $hasProfileFile = ProfileFileStorage::isValidFilename($profileFilename);
                ?>
                <article class="card" style="max-width:1000px;padding:24px;">
                    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:24px;">
                        <?php if ($hasProfileFile && ProfileFileStorage::isImageFilename($profileFilename)): ?>
                            <img src="../../uploads/profiles/<?= rawurlencode($profileFilename) ?>" alt="Photo de <?= eProfil($user['prenom'] . ' ' . $user['nom']) ?>" style="width:112px;height:112px;border-radius:50%;object-fit:cover;">
                        <?php else: ?>
                            <span class="card-icon" aria-hidden="true" style="width:112px;height:112px;border-radius:50%;font-size:34px;">
                                <?= $hasProfileFile && ProfileFileStorage::isPdfFilename($profileFilename) ? '<i class="bi bi-file-earmark-pdf"></i>' : eProfil(mb_substr((string) $user['prenom'], 0, 1) . mb_substr((string) $user['nom'], 0, 1)) ?>
                            </span>
                        <?php endif; ?>
                        <div style="flex:1;min-width:220px;">
                            <p class="eyebrow">Profil <?= eProfil($user['role']) ?></p>
                            <h2><?= eProfil($user['prenom'] . ' ' . $user['nom']) ?></h2>
                            <span class="status active">Compte actif</span>
                            <?php if ($hasProfileFile && ProfileFileStorage::isPdfFilename($profileFilename)): ?>
                                <p><a class="button secondary" href="profil.php?download=1"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Telecharger mon PDF</a></p>
                            <?php endif; ?>
                        </div>
                        <a class="button" href="profil.php?edit=1"><i class="bi bi-pencil-square" aria-hidden="true"></i> Modifier mon profil</a>
                    </div>
                    <div class="stats-grid">
                        <article class="stat-card"><div class="stat-card-head"><span class="stat-icon"><i class="bi bi-envelope" aria-hidden="true"></i></span><p>Email</p></div><strong style="font-size:1rem;overflow-wrap:anywhere;"><?= eProfil($user['email']) ?></strong></article>
                        <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-telephone" aria-hidden="true"></i></span><p>Telephone</p></div><strong style="font-size:1rem;"><?= eProfil($user['telephone']) ?></strong></article>
                        <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--amber"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><p>Ville</p></div><strong style="font-size:1rem;"><?= eProfil($user['ville']) ?></strong></article>
                        <article class="stat-card"><div class="stat-card-head"><span class="stat-icon stat-icon--blue"><i class="bi bi-calendar-check" aria-hidden="true"></i></span><p>Membre depuis</p></div><strong style="font-size:1rem;"><?= !empty($user['created_at']) ? eProfil(date('d/m/Y', strtotime($user['created_at']))) : '—' ?></strong></article>
                    </div>
                </article>
            <?php endif; ?>

            <?php if ($user && in_array($user['role'], ['agriculteur', 'acheteur'], true)): ?>
                <article class="card" style="max-width:1000px;padding:24px;margin-top:20px;">
                    <div class="card-heading"><span class="card-icon"><i class="bi bi-person-x" aria-hidden="true"></i></span><div><p class="eyebrow">Gestion du compte</p><h2>Desactiver mon compte</h2></div></div>
                    <p class="subtitle">Vous serez deconnecte immediatement. Vos dons, associations et historiques sont conserves, mais vous ne pourrez plus acceder au compte.</p>
                    <form method="post" onsubmit="return confirm('Desactiver definitivement votre compte ?');">
                        <input type="hidden" name="csrf_token" value="<?= eProfil($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="deactivate">
                        <button type="submit" class="button danger">Desactiver mon compte</button>
                    </form>
                </article>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
