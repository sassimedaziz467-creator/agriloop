<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require_once __DIR__ . '/../model/Utilisateur.php';

function saisirValeurReset(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    if ($value === false) {
        throw new RuntimeException('Lecture interrompue.');
    }

    return trim($value);
}

try {
    $utilisateur = Utilisateur::createWithDatabase();
    $email = strtolower(saisirValeurReset('Email du compte a recuperer : '));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        throw new InvalidArgumentException('Adresse email invalide.');
    }

    $user = $utilisateur->findByEmail($email);
    if (!$user) {
        throw new RuntimeException('Aucun compte ne correspond a cette adresse.');
    }

    fwrite(STDOUT, 'Compte trouve : ' . $user['prenom'] . ' ' . $user['nom']
        . ' (' . $user['role'] . ").\n");
    if (strtoupper(saisirValeurReset('Confirmer la reinitialisation ? (OUI/NON) : ')) !== 'OUI') {
        fwrite(STDOUT, "Operation annulee.\n");
        exit(0);
    }

    $password = saisirValeurReset('Nouveau mot de passe (12 caracteres minimum) : ');
    $confirmation = saisirValeurReset('Confirmer le mot de passe : ');
    if (mb_strlen($password) < 12 || $password !== $confirmation) {
        throw new InvalidArgumentException('Les mots de passe doivent correspondre et contenir au moins 12 caracteres.');
    }

    if (!$utilisateur->resetPasswordByEmail($email, $password)) {
        throw new RuntimeException('La reinitialisation du mot de passe a echoue.');
    }

    fwrite(STDOUT, "Mot de passe reinitialise. Les anciens liens de recuperation ont ete invalides.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
