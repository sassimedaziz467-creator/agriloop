<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';

require_once __DIR__ . '/../../controller/AssociationController.php';

$currentUser = $_SESSION['user'] ?? null;
$canRegisterAssociation = $currentUser !== null
    && ($currentUser['role'] ?? '') === 'acheteur';

$controller = new AssociationController(Association::createWithDatabase());
$errors = [];
$old = [
    'nom' => '',
    'domaine' => '',
    'ville' => '',
    'telephone' => '',
    'email' => '',
    'responsable' => '',
    'produit_demande' => '',
    'quantite_demandee_kg' => '',
    'capacite_kg' => '',
    'objectif_mensuel_kg' => '',
    'latitude' => '',
    'longitude' => '',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canRegisterAssociation) {
        $errors['authorization'] = 'Seuls les utilisateurs avec le role acheteur peuvent enregistrer une association.';
    } elseif (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors['csrf'] = 'Session invalide. Rechargez la page.';
    } elseif ((string) ($_POST['action'] ?? '') === 'create') {
        $old = array_intersect_key($_POST, $old);
        $_POST['id_user'] = (int) $currentUser['id'];
        $result = $controller->store($_POST, $_FILES['image'] ?? null);

        if ($result['success']) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Votre association a ete enregistree. Elle sera validee par l\'administrateur.',
            ];
            header('Location: association.php');
            exit;
        }

        $errors = $result['errors'];
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$activeAssociations = $controller->activeDirectory();

function eAssociation(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Enregistrer une association | AgriLoop</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="freshcart-template.css?v=20261222-4">
    <link rel="stylesheet" href="agriloop-template.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <a class="brand" href="../../index.php"><span class="brand-mark"></span>AgriLoop</a>
        <nav class="main-nav" aria-label="Navigation utilisateur">
            <a href="../../index.php">Accueil</a>
            <a href="association.php" aria-current="page">Associations</a>
            <a href="don.php">Dons</a>
            <a href="../../offres.php">Offres</a>
            <a href="../../avis.php">Avis</a>
            <?php if ($currentUser): ?>
                <a href="logout.php">Deconnexion (<?= eAssociation($currentUser['role']) ?>)</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
                <a href="register.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="fo-layout">
        <aside class="fo-sidebar" aria-label="Menu utilisateur">
            <p>ESPACE UTILISATEUR</p>
            <a href="../../index.php">Accueil</a>
            <a class="active" href="association.php">Associations</a>
            <a href="don.php">Dons</a>
            <?php if (($currentUser['role'] ?? '') === 'acheteur'): ?>
                <a href="../backoffice/associations-acheteur.php">Mes associations</a>
            <?php elseif (($currentUser['role'] ?? '') === 'agriculteur'): ?>
                <a href="../backoffice/dons-agriculteur.php">Mes dons</a>
            <?php elseif (($currentUser['role'] ?? '') === 'administrateur'): ?>
                <a href="../backoffice/dashboard.php">Back-office</a>
            <?php endif; ?>
            <a href="register.php">Inscription</a>
            <?php if ($currentUser): ?>
                <a href="logout.php">Deconnexion</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
            <?php endif; ?>
        </aside>
        <main class="content fo-main">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Demande partenaire</p>
                <h1>Enregistrer une association</h1>
                <p class="subtitle">Les informations seront examinees par l'administrateur.</p>
            </div>
        </div>

        <section class="admin-panel" style="margin-bottom:20px;">
            <div class="admin-panel-head">
                <div><h2>Associations partenaires</h2><p class="subtitle">Suivez leurs objectifs mensuels, les besoins produits recus et la capacite deja utilisee.</p></div>
            </div>
            <div class="stats-grid">
                <?php if (!$activeAssociations): ?>
                    <article class="stat-card"><p>Aucune association active pour le moment.</p><a href="don.php">Consulter le formulaire de don</a></article>
                <?php endif; ?>
                <?php foreach ($activeAssociations as $association): ?>
                    <?php
                        $imageFilename = (string) ($association['image_path'] ?? '');
                        $imageUrl = ImageStorage::isValidFilename($imageFilename)
                            ? '../../uploads/associations/' . rawurlencode($imageFilename)
                            : null;
                        $goal = (float) $association['objectif_mensuel_kg'];
                        $goalReceived = (float) $association['objectif_mensuel_recu_kg'];
                        $goalPercent = $goal > 0 ? (int) round(($goalReceived / $goal) * 100) : 0;
                        $goalBar = min(100, max(0, $goalPercent));
                        $demand = (float) $association['quantite_demandee_kg'];
                        $demandReceived = (float) $association['quantite_recue_kg'];
                        $demandPercent = $demand > 0 ? (int) round(($demandReceived / $demand) * 100) : 0;
                        $demandBar = min(100, max(0, $demandPercent));
                        $capacity = (float) $association['capacite_kg'];
                        $capacityUsed = (float) $association['capacite_mensuelle_utilisee_kg'];
                        $capacityPercent = $capacity > 0 ? (int) round(($capacityUsed / $capacity) * 100) : 0;
                        $capacityBar = min(100, max(0, $capacityPercent));
                    ?>
                    <article class="stat-card association-directory-card">
                        <div class="association-directory-meta">
                            <?php if ($imageUrl !== null): ?>
                                <img class="association-icon-bubble association-directory-photo" src="<?= eAssociation($imageUrl) ?>" alt="Photo de <?= eAssociation($association['nom']) ?>">
                            <?php else: ?>
                                <span class="association-icon-bubble"><i class="bi bi-house-heart" aria-hidden="true"></i></span>
                            <?php endif; ?>
                            <p><?= eAssociation($association['ville']) ?> · <?= eAssociation($association['domaine']) ?></p>
                        </div>
                        <strong><?= eAssociation($association['nom']) ?></strong>
                        <span class="association-need-bubble"><i class="bi bi-basket" aria-hidden="true"></i> <?= eAssociation($association['produit_demande'] ?: 'Produit non precise') ?></span>
                        <div class="association-directory-metrics">
                            <div class="association-directory-metric">
                                <div class="association-directory-metric-label"><span>Objectif mensuel · <?= date('m/Y') ?></span><strong><?= $goal > 0 ? number_format($goalReceived, 1, ',', ' ') . ' / ' . number_format($goal, 1, ',', ' ') . ' kg' : 'Non defini' ?></strong></div>
                                <?php if ($goal > 0): ?>
                                    <div class="association-progress" role="progressbar" aria-label="Objectif mensuel atteint" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $goalBar ?>"><span style="width: <?= $goalBar ?>%"></span></div>
                                    <small><?= $goalPercent ?> % de l'objectif atteint</small>
                                <?php endif; ?>
                            </div>
                            <div class="association-directory-metric">
                                <div class="association-directory-metric-label"><span>Besoin produit recu</span><strong><?= $demand > 0 ? number_format($demandReceived, 1, ',', ' ') . ' / ' . number_format($demand, 1, ',', ' ') . ' kg' : 'Non defini' ?></strong></div>
                                <?php if ($demand > 0): ?>
                                    <div class="association-progress association-progress--blue" role="progressbar" aria-label="Besoin produit recu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $demandBar ?>"><span style="width: <?= $demandBar ?>%"></span></div>
                                    <small><?= $demandPercent ?> % du besoin recu</small>
                                <?php endif; ?>
                            </div>
                            <div class="association-directory-metric">
                                <div class="association-directory-metric-label"><span>Capacite utilisee ce mois</span><strong><?= $capacity > 0 ? number_format($capacityUsed, 1, ',', ' ') . ' / ' . number_format($capacity, 1, ',', ' ') . ' kg' : 'Non definie' ?></strong></div>
                                <?php if ($capacity > 0): ?>
                                    <div class="association-progress association-progress--amber" role="progressbar" aria-label="Capacite mensuelle utilisee" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $capacityBar ?>"><span style="width: <?= $capacityBar ?>%"></span></div>
                                    <small><?= $capacityPercent ?> % de la capacite utilisee</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert <?= eAssociation($flash['type']) ?>" role="alert">
                <?= eAssociation($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($errors['csrf'])): ?>
            <div class="alert error" role="alert"><?= eAssociation($errors['csrf']) ?></div>
        <?php endif; ?>

        <?php if (!$canRegisterAssociation): ?>
            <div class="alert error" role="alert">
                <?= isset($errors['authorization'])
                    ? eAssociation($errors['authorization'])
                    : 'Connectez-vous avec le role acheteur pour enregistrer une association.' ?>
            </div>
            <article class="card" style="max-width:700px;padding:24px;">
                <p>Seuls les acheteurs peuvent envoyer une demande d'association.</p>
                <div class="form-actions">
                    <a class="button" href="login.php">Se connecter</a>
                    <a class="button secondary" href="register.php">Creer un compte acheteur</a>
                </div>
            </article>
        <?php else: ?>
        <article class="card" style="max-width:900px;padding:24px;">
            <form class="form-grid" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= eAssociation($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="create">
                <input type="hidden" id="association-latitude" name="latitude" value="<?= eAssociation($old['latitude']) ?>">
                <input type="hidden" id="association-longitude" name="longitude" value="<?= eAssociation($old['longitude']) ?>">

                <div class="field field-full location-picker">
                    <label>Position GPS de l'association (facultatif)</label>
                    <button class="button secondary" type="button" data-location-button>Partager ma position GPS</button>
                    <p class="subtitle" data-location-status aria-live="polite">La position sera utilisee sur la carte visible uniquement dans votre espace acheteur.</p>
                    <?php if (isset($errors['location'])): ?><small class="field-error"><?= eAssociation($errors['location']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="nom">Nom <span>*</span></label>
                    <input id="nom" name="nom" type="text" minlength="3" maxlength="150" required value="<?= eAssociation($old['nom']) ?>">
                    <?php if (isset($errors['nom'])): ?><small class="field-error"><?= eAssociation($errors['nom']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="domaine">Domaine d'activite <span>*</span></label>
                    <select id="domaine" name="domaine" required>
                        <option value="" disabled <?= $old['domaine'] === '' ? 'selected' : '' ?>>Choisir...</option>
                        <?php foreach (['Agriculture', 'Alimentation solidaire', 'Environnement'] as $domaine): ?>
                            <option value="<?= eAssociation($domaine) ?>" <?= $old['domaine'] === $domaine ? 'selected' : '' ?>><?= eAssociation($domaine) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['domaine'])): ?><small class="field-error"><?= eAssociation($errors['domaine']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="ville">Ville <span>*</span></label>
                    <select id="ville" name="ville" required>
                        <option value="" disabled <?= $old['ville'] === '' ? 'selected' : '' ?>>Choisir...</option>
                        <?php foreach (['Tunis', 'Sfax', 'Sousse', 'Nabeul', 'Kairouan', 'Gabes'] as $ville): ?>
                            <option value="<?= eAssociation($ville) ?>" <?= $old['ville'] === $ville ? 'selected' : '' ?>><?= eAssociation($ville) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['ville'])): ?><small class="field-error"><?= eAssociation($errors['ville']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="telephone">Telephone <span>*</span></label>
                    <input id="telephone" name="telephone" type="tel" inputmode="tel" autocomplete="tel" required value="<?= eAssociation($old['telephone']) ?>">
                    <?php if (isset($errors['telephone'])): ?><small class="field-error"><?= eAssociation($errors['telephone']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">Email <span>*</span></label>
                    <input id="email" name="email" type="email" maxlength="180" autocomplete="email" required value="<?= eAssociation($old['email']) ?>">
                    <?php if (isset($errors['email'])): ?><small class="field-error"><?= eAssociation($errors['email']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="responsable">Responsable <span>*</span></label>
                    <input id="responsable" name="responsable" type="text" minlength="3" maxlength="150" required value="<?= eAssociation($old['responsable']) ?>">
                    <?php if (isset($errors['responsable'])): ?><small class="field-error"><?= eAssociation($errors['responsable']) ?></small><?php endif; ?>
                </div>

                <div class="field field-full">
                    <label for="association-image">Photo de l'association</label>
                    <input id="association-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    <small class="subtitle">JPG, PNG ou WEBP · 5 Mo maximum.</small>
                    <?php if (isset($errors['image'])): ?><small class="field-error"><?= eAssociation($errors['image']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="produit_demande">Produit recherche <span>*</span></label>
                    <input id="produit_demande" name="produit_demande" type="text" minlength="2" maxlength="100" required value="<?= eAssociation($old['produit_demande']) ?>">
                    <?php if (isset($errors['produit_demande'])): ?><small class="field-error"><?= eAssociation($errors['produit_demande']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="quantite_demandee_kg">Quantite recherchee (kg) <span>*</span></label>
                    <input id="quantite_demandee_kg" name="quantite_demandee_kg" type="number" min="0.1" max="1000000" step="0.1" required value="<?= eAssociation($old['quantite_demandee_kg']) ?>">
                    <?php if (isset($errors['quantite_demandee_kg'])): ?><small class="field-error"><?= eAssociation($errors['quantite_demandee_kg']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="capacite_kg">Capacite mensuelle de reception (kg)</label>
                    <input id="capacite_kg" name="capacite_kg" type="number" min="0" max="1000000" step="0.1" value="<?= eAssociation($old['capacite_kg']) ?>">
                    <?php if (isset($errors['capacite_kg'])): ?><small class="field-error"><?= eAssociation($errors['capacite_kg']) ?></small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="objectif_mensuel_kg">Objectif mensuel (kg)</label>
                    <input id="objectif_mensuel_kg" name="objectif_mensuel_kg" type="number" min="0" max="1000000" step="0.1" value="<?= eAssociation($old['objectif_mensuel_kg']) ?>">
                    <?php if (isset($errors['objectif_mensuel_kg'])): ?><small class="field-error"><?= eAssociation($errors['objectif_mensuel_kg']) ?></small><?php endif; ?>
                </div>

                <div class="form-actions field-full">
                    <button type="reset" class="button neutral">Effacer</button>
                    <button type="submit" class="button">Envoyer la demande</button>
                </div>
            </form>
        </article>
        <?php endif; ?>
        </main>
    </div>
</div>
<script src="../assets/typing-controls.js"></script>
<script src="../assets/location-picker.js"></script>
</body>
</html>
