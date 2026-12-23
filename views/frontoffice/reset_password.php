<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../model/Utilisateur.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$utilisateur = Utilisateur::createWithDatabase();
$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$tokenIsWellFormed = preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1;
$tokenHash = $tokenIsWellFormed ? hash('sha256', $token) : '';
$errors = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Session invalide. Rechargez la page puis recommencez.';
    } elseif (!$tokenIsWellFormed || !$utilisateur->isPasswordResetValid($tokenHash)) {
        $errors[] = 'Ce lien est invalide ou a expire. Demandez un nouveau lien.';
    } else {
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['mot_de_passe_confirmation'] ?? '');
        if (mb_strlen($password) < 12) {
            $errors[] = 'Le mot de passe doit contenir au moins 12 caracteres.';
        } elseif ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        } elseif ($utilisateur->consumePasswordReset($tokenHash, $password)) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Mot de passe modifie. Vous pouvez vous connecter.',
            ];
            header('Location: login.php');
            exit;
        } else {
            $errors[] = 'Ce lien est invalide ou a expire. Demandez un nouveau lien.';
        }
    }
}

$tokenIsValid = $tokenIsWellFormed && $utilisateur->isPasswordResetValid($tokenHash);

function eResetPassword(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reinitialiser le mot de passe | AgriLoop</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="freshcart-template.css">
    <link rel="stylesheet" href="agriloop-template.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <a class="brand" href="../../index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav"><a href="../../index.php">Accueil</a><a href="login.php">Connexion</a></nav>
    </header>
    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a href="../../index.php">Accueil</a>
            <a href="login.php">Connexion</a>
        </aside>
        <main class="content fo-main">
            <div class="page-heading">
                <div><p class="eyebrow">Securite du compte</p><h1>Nouveau mot de passe</h1><p class="subtitle">Choisissez un mot de passe d'au moins 12 caracteres.</p></div>
            </div>
            <?php foreach ($errors as $error): ?><div class="alert error" role="alert"><?= eResetPassword($error) ?></div><?php endforeach; ?>
            <?php if ($tokenIsValid): ?>
                <article class="card" style="max-width:520px;padding:24px;">
                    <form class="form-grid" method="post">
                        <input type="hidden" name="csrf_token" value="<?= eResetPassword($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="token" value="<?= eResetPassword($token) ?>">
                        <div class="field field-full">
                            <label for="mot_de_passe">Nouveau mot de passe</label>
                            <input id="mot_de_passe" name="mot_de_passe" type="password" minlength="12" autocomplete="new-password" required>
                        </div>
                        <div class="field field-full">
                            <label for="mot_de_passe_confirmation">Confirmer le mot de passe</label>
                            <input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                        </div>
                        <div class="form-actions field-full"><button type="submit" class="button">Enregistrer le mot de passe</button></div>
                    </form>
                </article>
            <?php elseif (!$errors): ?>
                <div class="alert error" role="alert">Ce lien est invalide ou a expire. <a href="forgot_password.php">Demander un nouveau lien</a>.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
