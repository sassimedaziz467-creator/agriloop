<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

$currentUser = activeSessionUser();
if (!$currentUser) {
    header('Location: ../frontoffice/login.php');
    exit;
}
if (($currentUser['role'] ?? '') !== 'agriculteur') {
    http_response_code(403);
    exit('Acces reserve aux agriculteurs.');
}

require_once __DIR__ . '/../../controller/DonController.php';

$controller = new DonController(Don::createWithDatabase());
$userId = (int) $currentUser['id'];
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$donation = $id !== false && $id > 0 ? $controller->findForUser((int) $id, $userId) : null;
if (!$donation) {
    http_response_code(404);
    exit('Don introuvable.');
}
if ($donation['statut'] !== 'en_attente') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Seuls les dons en attente peuvent etre modifies.'];
    header('Location: dons-agriculteur.php');
    exit;
}

$errors = [];
$associations = $controller->associationsActives();
$productsByAssociation = $controller->produitsDemandesParAssociation();
$old = [
    'id_association' => (string) $donation['id_association'],
    'produit' => (string) $donation['produit'],
    'quantite' => (string) $donation['quantite'],
    'date_retrait' => (string) $donation['date_retrait'],
    'date_consommation' => (string) ($donation['date_consommation'] ?? ''),
    'remarque' => (string) ($donation['remarque'] ?? ''),
    'latitude' => (string) ($donation['latitude'] ?? ''),
    'longitude' => (string) ($donation['longitude'] ?? ''),
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors['csrf'] = 'Session invalide. Rechargez la page.';
    } else {
        $result = $controller->updateForUser((int) $id, $userId, $_POST);
        if ($result['success']) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Don modifie. Il reste en attente de validation.'];
            header('Location: dons-agriculteur.php');
            exit;
        }
        $errors = $result['errors'] ?? ['don' => 'Modification impossible.'];
        $old = array_merge($old, array_intersect_key($_POST, $old));
        $donation = $controller->findForUser((int) $id, $userId);
        if (!$donation || $donation['statut'] !== 'en_attente') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => $errors['don'] ?? 'Ce don ne peut plus etre modifie.'];
            header('Location: dons-agriculteur.php');
            exit;
        }
    }
}

function eEditFarmerDonation(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier mon don | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="brand" href="dons-agriculteur.php"><span class="brand-mark"></span><span>AgriLoop<small>Espace agriculteur</small></span></a>
        <nav aria-label="Navigation agriculteur">
            <p class="nav-title">Mes activites</p>
            <a class="admin-nav-link active" href="dons-agriculteur.php">Mes dons</a>
            <a class="admin-nav-link" href="../frontoffice/don.php">Proposer un don</a>
            <p class="nav-title">Compte</p>
            <a class="admin-nav-link" href="../frontoffice/profil.php">Mon profil</a>
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div><p class="eyebrow">Espace agriculteur</p><h1>Modifier mon don</h1></div>
            <a class="button secondary" href="dons-agriculteur.php">Retour a mes dons</a>
        </header>
        <section class="admin-content">
        <p class="subtitle">Un don modifie reste en attente. Seul un administrateur peut le confirmer ou le supprimer.</p>
        <article class="card" style="padding:24px;">
            <?php foreach ($errors as $error): ?>
                <p class="field-error" role="alert"><?= eEditFarmerDonation($error) ?></p>
            <?php endforeach; ?>
            <form class="form-grid" method="post">
                <input type="hidden" name="csrf_token" value="<?= eEditFarmerDonation($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <input type="hidden" id="don-latitude" name="latitude" value="<?= eEditFarmerDonation($old['latitude']) ?>">
                <input type="hidden" id="don-longitude" name="longitude" value="<?= eEditFarmerDonation($old['longitude']) ?>">
                <div class="field field-full">
                    <label for="id_association">Association destinataire *</label>
                    <select id="id_association" name="id_association" required>
                        <option value="">Choisir une association active...</option>
                        <?php foreach ($associations as $association): ?>
                            <?php $associationId = (string) $association['id']; ?>
                            <?php if (!empty($productsByAssociation[$associationId]) || $old['id_association'] === $associationId): ?>
                                <option value="<?= eEditFarmerDonation($associationId) ?>" <?= $old['id_association'] === $associationId ? 'selected' : '' ?>><?= eEditFarmerDonation($association['nom']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['id_association'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['id_association']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="produit">Produit demande *</label>
                    <select id="produit" name="produit" required>
                        <option value="">Choisir un produit demande...</option>
                        <?php
                            $selectedAssociation = $old['id_association'];
                            $availableProducts = $productsByAssociation[$selectedAssociation] ?? [];
                        ?>
                        <?php if ($old['produit'] !== '' && !in_array($old['produit'], $availableProducts, true)): ?>
                            <option value="<?= eEditFarmerDonation($old['produit']) ?>" selected><?= eEditFarmerDonation($old['produit']) ?> — a revalider</option>
                        <?php endif; ?>
                        <?php foreach ($availableProducts as $product): ?>
                            <option value="<?= eEditFarmerDonation($product) ?>" <?= $old['produit'] === $product ? 'selected' : '' ?>><?= eEditFarmerDonation($product) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['produit'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['produit']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="quantite">Quantite (kg) *</label>
                    <input id="quantite" name="quantite" type="number" min="0.1" max="1000000" step="0.1" required value="<?= eEditFarmerDonation($old['quantite']) ?>">
                    <?php if (isset($errors['quantite'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['quantite']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="date_retrait">Date de retrait *</label>
                    <input id="date_retrait" name="date_retrait" type="date" min="<?= date('Y-m-d') ?>" required value="<?= eEditFarmerDonation($old['date_retrait']) ?>">
                    <?php if (isset($errors['date_retrait'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['date_retrait']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="date_consommation">Date de consommation *</label>
                    <input id="date_consommation" name="date_consommation" type="date" min="<?= eEditFarmerDonation($old['date_retrait']) ?>" required value="<?= eEditFarmerDonation($old['date_consommation']) ?>">
                    <?php if (isset($errors['date_consommation'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['date_consommation']) ?></small><?php endif; ?>
                </div>
                <div class="field field-full">
                    <label for="remarque">Remarque</label>
                    <textarea id="remarque" name="remarque" maxlength="1000" rows="4"><?= eEditFarmerDonation($old['remarque']) ?></textarea>
                </div>
                <div class="field field-full location-picker">
                    <label>Position GPS du don (facultatif)</label>
                    <button class="button secondary" type="button" data-location-button>Mettre a jour ma position GPS</button>
                    <p class="subtitle" data-location-status aria-live="polite">
                        <?= $old['latitude'] !== '' && $old['longitude'] !== '' ? 'Position GPS enregistree.' : 'Aucune position GPS enregistree.' ?>
                    </p>
                    <?php if (isset($errors['location'])): ?><small class="field-error"><?= eEditFarmerDonation($errors['location']) ?></small><?php endif; ?>
                </div>
                <div class="form-actions field-full">
                    <a class="button neutral" href="dons-agriculteur.php">Annuler</a>
                    <button class="button" type="submit">Enregistrer les modifications</button>
                </div>
            </form>
        </article>
        </section>
    </main>
</div>
<script type="application/json" id="produits-par-association"><?= json_encode($productsByAssociation, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script src="../assets/donation-association.js?v=<?= filemtime(__DIR__ . '/../assets/donation-association.js') ?>"></script>
<script src="../assets/location-picker.js"></script>
</body>
</html>
