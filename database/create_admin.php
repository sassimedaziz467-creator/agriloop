<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/Database.php';

function saisirValeur(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    if ($value === false) {
        throw new RuntimeException('Lecture interrompue.');
    }

    return trim($value);
}

try {
    $pdo = Database::getConnexion();
    $adminCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM utilisateur WHERE role = 'administrateur'"
    )->fetchColumn();
    if ($adminCount > 0) {
        fwrite(STDOUT, "Un compte administrateur existe deja. Connectez-vous via la page de connexion.\n");
        exit(0);
    }

    fwrite(STDOUT, "Creation du premier compte administrateur AgriLoop.\n");
    $nom = saisirValeur('Nom : ');
    $prenom = saisirValeur('Prenom : ');
    $email = strtolower(saisirValeur('Email : '));
    $telephone = saisirValeur('Telephone : ');
    $ville = saisirValeur('Ville : ');
    $password = saisirValeur('Mot de passe (12 caracteres minimum) : ');
    $passwordConfirmation = saisirValeur('Confirmer le mot de passe : ');

    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100
        || mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
        throw new InvalidArgumentException('Le nom et le prenom doivent contenir entre 2 et 100 caracteres.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
        throw new InvalidArgumentException('Adresse email invalide.');
    }
    if (!preg_match('/^\+?[0-9][0-9 .-]{7,29}$/', $telephone)) {
        throw new InvalidArgumentException('Numero de telephone invalide.');
    }
    if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
        throw new InvalidArgumentException('La ville doit contenir entre 2 et 100 caracteres.');
    }
    if (mb_strlen($password) < 12 || $password !== $passwordConfirmation) {
        throw new InvalidArgumentException('Le mot de passe doit contenir au moins 12 caracteres et les deux saisies doivent correspondre.');
    }

    $lockName = 'agriloop_initial_admin';
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lockStmt->execute(['lock_name' => $lockName]);
    if ((int) $lockStmt->fetchColumn() !== 1) {
        throw new RuntimeException('Impossible d’obtenir le verrou de creation. Reessayez.');
    }

    try {
        $pdo->beginTransaction();
        $adminCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM utilisateur WHERE role = 'administrateur'"
        )->fetchColumn();
        if ($adminCount > 0) {
            throw new RuntimeException('Un compte administrateur a ete cree entre-temps. Aucun compte n’a ete ajoute.');
        }

        $emailStmt = $pdo->prepare('SELECT 1 FROM utilisateur WHERE email = :email');
        $emailStmt->execute(['email' => $email]);
        if ($emailStmt->fetchColumn()) {
            throw new InvalidArgumentException('Cette adresse email est deja utilisee.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO utilisateur
             (nom, prenom, email, mot_de_passe, telephone, ville, role, actif)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :telephone, :ville, "administrateur", 1)'
        );
        $insert->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'telephone' => $telephone,
            'ville' => $ville,
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    } finally {
        $releaseStmt = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $releaseStmt->execute(['lock_name' => $lockName]);
    }

    fwrite(STDOUT, "Compte administrateur cree pour {$email}.\n");
    fwrite(STDOUT, "Connectez-vous sur http://localhost/agriloop-main/views/frontoffice/login.php ; l’espace admin s’ouvrira automatiquement.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
