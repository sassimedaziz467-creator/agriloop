<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/Database.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'administrateur') {
    header('Location: ../frontoffice/login.php');
    exit;
}

$pdo = Database::getConnexion();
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
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['nom'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $errors[] = 'Le nom de l’offre doit contenir entre 2 et 100 caracteres.';
            } else {
                try {
                    if ($id > 0) {
                        $stmt = $pdo->prepare('UPDATE offre SET nom = :nom WHERE id = :id');
                        $stmt->execute(['nom' => $name, 'id' => $id]);
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO offre (nom) VALUES (:nom)');
                        $stmt->execute(['nom' => $name]);
                    }
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Offre enregistree.'];
                    header('Location: offres.php');
                    exit;
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $errors[] = 'Une offre porte deja ce nom.';
                }
            }
        } elseif ($action === 'active' && $id > 0) {
            $active = (string) ($_POST['active'] ?? '') === '1' ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE offre SET actif = :actif WHERE id = :id');
            $stmt->execute(['actif' => $active, 'id' => $id]);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => $active ? 'Offre activee.' : 'Offre desactivee.',
            ];
            header('Location: offres.php');
            exit;
        } elseif ($action === 'delete' && $id > 0) {
            $reviewCount = $pdo->prepare('SELECT COUNT(*) FROM avis WHERE idOffre = :id');
            $reviewCount->execute(['id' => $id]);
            if ((int) $reviewCount->fetchColumn() > 0) {
                $errors[] = 'Cette offre est liee a des avis. Desactivez-la plutot que de la supprimer.';
            } else {
                try {
                    $stmt = $pdo->prepare('DELETE FROM offre WHERE id = :id');
                    $stmt->execute(['id' => $id]);
                    if ($stmt->rowCount() === 0) {
                        $errors[] = 'Offre introuvable.';
                    } else {
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Offre supprimee.'];
                        header('Location: offres.php');
                        exit;
                    }
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $errors[] = 'Cette offre est liee a des avis et ne peut pas etre supprimee.';
                }
            }
        }
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT id, nom FROM offre WHERE id = :id');
    $stmt->execute(['id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

$offers = $pdo->query(
    'SELECT o.id, o.nom, o.actif, COUNT(a.id) AS avis_count
     FROM offre o
     LEFT JOIN avis a ON a.idOffre = o.id
     GROUP BY o.id, o.nom, o.actif
     ORDER BY o.nom ASC'
)->fetchAll();

function eOffer(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des offres | AgriLoop</title>
    <link rel="stylesheet" href="../frontoffice/styles.css">
    <link rel="stylesheet" href="../frontoffice/freshcart-template.css">
    <link rel="stylesheet" href="../frontoffice/agriloop-template.css">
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
            <a class="admin-nav-link active" href="offres.php">Offres</a>
            <a class="admin-nav-link" href="signalements.php">Avis et signalements</a>
            <a class="admin-nav-link" href="../../index.php">Retour au site</a>
            <a class="admin-nav-link" href="../frontoffice/logout.php">Deconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="eyebrow">Catalogue utilise par les avis</p>
                <h1>Gestion des offres</h1>
            </div>
            <a class="button secondary" href="../../index.php">Retour au site</a>
        </header>

        <section class="admin-content">
            <?php if ($flash): ?>
                <div class="alert <?= eOffer($flash['type']) ?>" role="status"><?= eOffer($flash['message']) ?></div>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert error" role="alert"><?= eOffer($error) ?></div>
            <?php endforeach; ?>

            <section class="grid-layout">
                <article class="card form-card">
                    <h2><?= $editing ? 'Modifier une offre' : 'Ajouter une offre' ?></h2>
                    <form class="form-grid" method="post">
                        <input type="hidden" name="csrf_token" value="<?= eOffer($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="save">
                        <?php if ($editing): ?>
                            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                        <?php endif; ?>
                        <div class="field field-full">
                            <label for="nom">Nom de l’offre *</label>
                            <input id="nom" name="nom" type="text" minlength="2" maxlength="100" required value="<?= eOffer($editing['nom'] ?? $_POST['nom'] ?? '') ?>">
                        </div>
                        <div class="form-actions field-full">
                            <?php if ($editing): ?><a class="button secondary" href="offres.php">Annuler</a><?php endif; ?>
                            <button class="button" type="submit">Enregistrer</button>
                        </div>
                    </form>
                </article>

                <article class="card list-card">
                    <h2>Offres en base de donnees</h2>
                    <?php if (!$offers): ?>
                        <p>Aucune offre enregistree.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr><th>Offre</th><th>Avis</th><th>Etat</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($offers as $offer): ?>
                                        <tr>
                                            <td><?= eOffer($offer['nom']) ?></td>
                                            <td><?= (int) $offer['avis_count'] ?></td>
                                            <td><?= (int) $offer['actif'] === 1 ? 'Active' : 'Desactivee' ?></td>
                                            <td class="table-actions">
                                                <a class="button secondary" href="offres.php?edit=<?= (int) $offer['id'] ?>">Modifier</a>
                                                <form method="post">
                                                    <input type="hidden" name="csrf_token" value="<?= eOffer($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="action" value="active">
                                                    <input type="hidden" name="id" value="<?= (int) $offer['id'] ?>">
                                                    <input type="hidden" name="active" value="<?= (int) $offer['actif'] === 1 ? '0' : '1' ?>">
                                                    <button class="button <?= (int) $offer['actif'] === 1 ? 'danger' : 'secondary' ?>" type="submit">
                                                        <?= (int) $offer['actif'] === 1 ? 'Desactiver' : 'Activer' ?>
                                                    </button>
                                                </form>
                                                <form method="post" onsubmit="return confirm('Supprimer cette offre ?');">
                                                    <input type="hidden" name="csrf_token" value="<?= eOffer($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $offer['id'] ?>">
                                                    <button class="button danger" type="submit" <?= (int) $offer['avis_count'] > 0 ? 'disabled title="Des avis sont liés à cette offre"' : '' ?>>
                                                        Supprimer
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </article>
            </section>
        </section>
    </main>
</div>
</body>
</html>
