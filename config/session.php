<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function activeSessionUser(): ?array
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) ? $user : null;
}

function clearInactiveSessionUser(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Votre compte est desactive. Contactez l administrateur.',
    ];
}

$sessionLifetime = 1800;
if (isset($_SESSION['last_activity'])
    && (time() - (int) $_SESSION['last_activity']) > $sessionLifetime) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

if (isset($_SESSION['user'])) {
    $sessionUser = $_SESSION['user'];
    $sessionUserId = is_array($sessionUser)
        ? filter_var($sessionUser['id'] ?? null, FILTER_VALIDATE_INT)
        : false;
    if ($sessionUserId === false || $sessionUserId <= 0) {
        clearInactiveSessionUser();
    } else {
        require_once __DIR__ . '/Database.php';
        $statement = Database::getConnexion()->prepare(
            'SELECT id, nom, prenom, email, role, actif
             FROM utilisateur WHERE id = :id'
        );
        $statement->execute(['id' => $sessionUserId]);
        $databaseUser = $statement->fetch();
        if (!$databaseUser || (int) $databaseUser['actif'] !== 1) {
            clearInactiveSessionUser();
        } else {
            $_SESSION['user'] = [
                'id' => (int) $databaseUser['id'],
                'nom' => $databaseUser['nom'],
                'prenom' => $databaseUser['prenom'],
                'email' => $databaseUser['email'],
                'role' => $databaseUser['role'],
            ];
        }
    }
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://unpkg.com; script-src 'self' 'unsafe-inline' https://unpkg.com; img-src 'self' data: https://unpkg.com https://*.tile.openstreetmap.org");
