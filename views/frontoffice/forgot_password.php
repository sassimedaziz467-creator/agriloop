<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../model/Utilisateur.php';
require_once __DIR__ . '/../../config/PasswordResetMailer.php';

header('Cache-Control: no-store, private');

$utilisateur = Utilisateur::createWithDatabase();
$message = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'Session invalide. Rechargez la page puis recommencez.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 180) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            if ($utilisateur->issuePasswordReset($email, $tokenHash)) {
                try {
                    $baseUrl = getenv('AGRILOOP_BASE_URL') ?: 'http://localhost/agriloop-main';
                    $parts = parse_url($baseUrl);
                    if (!filter_var($baseUrl, FILTER_VALIDATE_URL)
                        || !is_array($parts)
                        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                        || empty($parts['host'])
                        || isset($parts['user'])
                        || isset($parts['pass'])
                        || isset($parts['query'])
                        || isset($parts['fragment'])
                        || preg_match('/[\r\n]/', $baseUrl)) {
                        throw new RuntimeException('AGRILOOP_BASE_URL est invalide.');
                    }

                    $resetUrl = rtrim($baseUrl, '/')
                        . '/views/frontoffice/reset_password.php?token='
                        . rawurlencode($token);
                    PasswordResetMailer::send($email, $resetUrl);
                } catch (RuntimeException $exception) {
                    $utilisateur->clearPasswordReset($tokenHash);
                    error_log('AgriLoop password reset email delivery failed: ' . $exception->getMessage());
                }
            }
        }

        $message = 'Si ce compte existe, un lien de recuperation sera envoye.';
    }
}

function eForgotPassword(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublie | AgriLoop</title>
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
            <a href="register.php">Inscription</a>
            <a class="active" href="login.php">Connexion</a>
        </aside>
        <main class="content fo-main">
            <div class="page-heading">
                <div><p class="eyebrow">Recuperation du compte</p><h1>Mot de passe oublie ?</h1><p class="subtitle">Recevez un lien de reinitialisation a l'adresse associee a votre compte.</p></div>
            </div>
            <?php if ($message !== null): ?><div class="alert <?= str_starts_with($message, 'Session invalide') ? 'error' : 'success' ?>" role="status"><?= eForgotPassword($message) ?></div><?php endif; ?>
            <article class="card" style="max-width:520px;padding:24px;">
                <form class="form-grid" method="post">
                    <input type="hidden" name="csrf_token" value="<?= eForgotPassword($_SESSION['csrf_token']) ?>">
                    <div class="field field-full">
                        <label for="email">Adresse email</label>
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="180" required>
                    </div>
                    <div class="form-actions field-full">
                        <button type="submit" class="button">Envoyer le lien</button>
                        <a class="button secondary" href="login.php">Retour connexion</a>
                    </div>
                </form>
            </article>
        </main>
    </div>
</div>
</body>
</html>
