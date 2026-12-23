<?php
$sidebarScriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$sidebarDirectory = rtrim(dirname($sidebarScriptPath), '/.');
$frontofficeSuffix = '/views/frontoffice';
$sidebarBasePath = str_ends_with($sidebarDirectory, $frontofficeSuffix)
    ? substr($sidebarDirectory, 0, -strlen($frontofficeSuffix))
    : $sidebarDirectory;
$sidebarBasePath = rtrim($sidebarBasePath, '/');
$sidebarHref = static fn (string $path): string => htmlspecialchars(
    $sidebarBasePath . '/' . ltrim($path, '/'),
    ENT_QUOTES,
    'UTF-8'
);
$sidebarUser = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
$sidebarRole = (string) ($sidebarUser['role'] ?? '');
$sidebarPage = basename($sidebarScriptPath);
$sidebarCurrent = [
    'association.php' => 'associations',
    'avis.php' => 'reviews',
    'classement-eco.php' => 'ranking',
    'don.php' => 'donations',
    'forgot_password.php' => 'account',
    'login.php' => 'account',
    'offres.php' => 'offers',
    'profil.php' => 'profile',
    'register.php' => 'account',
    'reset_password.php' => 'account',
    'signalement.php' => 'reports',
][$sidebarPage] ?? '';

if ($sidebarPage === 'index.php') {
    $sidebarCurrent = match ($_GET['route'] ?? '') {
        'parcelles', 'backoffice.parcelles' => 'parcels',
        'consommations', 'backoffice.consommations' => 'water',
        default => 'home',
    };
}

$sidebarLinks = [
    ['home', 'Accueil', 'index.php'],
    ['parcels', 'Parcelles', 'index.php?route=parcelles'],
    ['water', "Consommations d'eau", 'index.php?route=consommations'],
    ['associations', 'Associations', 'views/frontoffice/association.php'],
    ['donations', 'Dons', 'views/frontoffice/don.php'],
    ['offers', 'Offres', 'offres.php'],
    ['reviews', 'Avis', 'avis.php'],
    ['reports', 'Signaler un avis', 'signalement.php'],
    ['ranking', 'Classement écologique', 'views/frontoffice/classement-eco.php'],
];
?>
<aside class="fo-sidebar" aria-label="Menu utilisateur">
    <p>ESPACE UTILISATEUR</p>
    <?php foreach ($sidebarLinks as [$key, $label, $path]): ?>
        <a href="<?= $sidebarHref($path) ?>"<?= $sidebarCurrent === $key ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
    <?php if ($sidebarUser !== null): ?>
        <?php if ($sidebarRole === 'acheteur'): ?>
            <a href="<?= $sidebarHref('views/backoffice/associations-acheteur.php') ?>">Mes associations</a>
        <?php elseif ($sidebarRole === 'agriculteur'): ?>
            <a href="<?= $sidebarHref('views/backoffice/dons-agriculteur.php') ?>">Mes dons</a>
        <?php elseif ($sidebarRole === 'administrateur'): ?>
            <a href="<?= $sidebarHref('views/backoffice/dashboard.php') ?>">Back-office</a>
        <?php endif; ?>
        <a href="<?= $sidebarHref('views/frontoffice/profil.php') ?>"<?= $sidebarCurrent === 'profile' ? ' class="active" aria-current="page"' : '' ?>>Mon profil</a>
        <a href="<?= $sidebarHref('views/frontoffice/logout.php') ?>">Déconnexion</a>
    <?php else: ?>
        <a href="<?= $sidebarHref('views/frontoffice/register.php') ?>"<?= $sidebarCurrent === 'account' && $sidebarPage === 'register.php' ? ' class="active" aria-current="page"' : '' ?>>Inscription</a>
        <a href="<?= $sidebarHref('views/frontoffice/login.php') ?>"<?= $sidebarCurrent === 'account' && $sidebarPage !== 'register.php' ? ' class="active" aria-current="page"' : '' ?>>Connexion</a>
    <?php endif; ?>
</aside>
