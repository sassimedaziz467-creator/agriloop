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

$controller = new AssociationController(Association::createWithDatabase());
$userId = (int) $currentUser['id'];
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$association = $id !== false && $id > 0
    ? $controller->findForUser((int) $id, $userId)
    : null;
if (!$association) {
    http_response_code(404);
    exit('Association introuvable.');
}
if (!in_array($association['statut'], ['en_attente', 'active'], true)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Cette association annulee ne peut plus etre modifiee.'];
    header('Location: associations-acheteur.php');
    exit;
}

$errors = [];
$old = [
    'nom' => (string) $association['nom'],
    'domaine' => (string) $association['domaine'],
    'ville' => (string) $association['ville'],
    'telephone' => (string) $association['telephone'],
    'email' => (string) $association['email'],
    'responsable' => (string) $association['responsable'],
    'produit_demande' => (string) $association['produit_demande'],
    'quantite_demandee_kg' => (string) $association['quantite_demandee_kg'],
    'capacite_kg' => (string) $association['capacite_kg'],
    'objectif_mensuel_kg' => (string) $association['objectif_mensuel_kg'],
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
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Association modifiee. Elle reste soumise aux regles de validation.'];
            header('Location: associations-acheteur.php');
            exit;
        }
        $errors = $result['errors'] ?? ['association' => 'Modification impossible.'];
        $old = array_merge($old, array_intersect_key($_POST, $old));
    }
}

function eEditBuyerAssociation(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier mon association | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
</head>
<body>
<div class="page">
    <main class="content" style="max-width:900px;margin:40px auto;">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Espace acheteur</p>
                <h1>Modifier mon association</h1>
                <p class="subtitle">Vous gerez les informations, les objectifs et la capacite. Seul un administrateur peut accepter ou supprimer l'association.</p>
            </div>
        </div>
        <article class="card" style="padding:24px;">
            <?php foreach ($errors as $error): ?>
                <p class="field-error" role="alert"><?= eEditBuyerAssociation($error) ?></p>
            <?php endforeach; ?>
            <form class="form-grid" method="post">
                <input type="hidden" name="csrf_token" value="<?= eEditBuyerAssociation($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <div class="field">
                    <label for="nom">Nom de l'association *</label>
                    <input id="nom" name="nom" type="text" minlength="3" maxlength="150" required value="<?= eEditBuyerAssociation($old['nom']) ?>">
                    <?php if (isset($errors['nom'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['nom']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="domaine">Domaine d'activite *</label>
                    <input id="domaine" name="domaine" type="text" maxlength="100" required value="<?= eEditBuyerAssociation($old['domaine']) ?>">
                    <?php if (isset($errors['domaine'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['domaine']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="ville">Ville *</label>
                    <input id="ville" name="ville" type="text" maxlength="100" required value="<?= eEditBuyerAssociation($old['ville']) ?>">
                    <?php if (isset($errors['ville'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['ville']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="telephone">Telephone *</label>
                    <input id="telephone" name="telephone" type="tel" maxlength="30" required value="<?= eEditBuyerAssociation($old['telephone']) ?>">
                    <?php if (isset($errors['telephone'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['telephone']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="email">Email *</label>
                    <input id="email" name="email" type="email" maxlength="180" required value="<?= eEditBuyerAssociation($old['email']) ?>">
                    <?php if (isset($errors['email'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['email']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="responsable">Responsable *</label>
                    <input id="responsable" name="responsable" type="text" minlength="3" maxlength="150" required value="<?= eEditBuyerAssociation($old['responsable']) ?>">
                    <?php if (isset($errors['responsable'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['responsable']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="produit_demande">Produit demande *</label>
                    <input id="produit_demande" name="produit_demande" type="text" minlength="2" maxlength="100" required value="<?= eEditBuyerAssociation($old['produit_demande']) ?>">
                    <?php if (isset($errors['produit_demande'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['produit_demande']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="quantite_demandee_kg">Quantite demandee (kg) *</label>
                    <input id="quantite_demandee_kg" name="quantite_demandee_kg" type="number" min="0.1" max="1000000" step="0.1" required value="<?= eEditBuyerAssociation($old['quantite_demandee_kg']) ?>">
                    <?php if (isset($errors['quantite_demandee_kg'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['quantite_demandee_kg']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="objectif_mensuel_kg">Objectif mensuel (kg)</label>
                    <input id="objectif_mensuel_kg" name="objectif_mensuel_kg" type="number" min="0" max="1000000" step="0.1" required value="<?= eEditBuyerAssociation($old['objectif_mensuel_kg']) ?>">
                    <?php if (isset($errors['objectif_mensuel_kg'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['objectif_mensuel_kg']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="capacite_kg">Capacite mensuelle maximale (kg)</label>
                    <input id="capacite_kg" name="capacite_kg" type="number" min="0" max="1000000" step="0.1" required value="<?= eEditBuyerAssociation($old['capacite_kg']) ?>">
                    <?php if (isset($errors['capacite_kg'])): ?><small class="field-error"><?= eEditBuyerAssociation($errors['capacite_kg']) ?></small><?php endif; ?>
                </div>
                <p class="subtitle field-full">La capacite ne peut pas etre inferieure aux dons recus ou reserves pour un mois en cours ou futur.</p>
                <div class="form-actions field-full">
                    <a class="button neutral" href="associations-acheteur.php">Annuler</a>
                    <button class="button" type="submit">Enregistrer les modifications</button>
                </div>
            </form>
        </article>
    </main>
</div>
<script src="../assets/typing-controls.js"></script>
</body>
</html>
