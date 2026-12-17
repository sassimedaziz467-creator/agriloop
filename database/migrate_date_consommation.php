<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getConnexion();
    $column = $pdo->query("SHOW COLUMNS FROM don LIKE 'date_consommation'")->fetch();

    if ($column) {
        echo "La colonne date_consommation existe deja.\n";
        exit(0);
    }

    $pdo->exec('ALTER TABLE don ADD COLUMN date_consommation DATE NULL AFTER date_retrait');
    echo "Colonne date_consommation ajoutee avec succes.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
