<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getConnexion();
    $columns = array_column($pdo->query('SHOW COLUMNS FROM utilisateur')->fetchAll(), 'Field');
    if (!in_array('profile_file_path', $columns, true)) {
        $pdo->exec('ALTER TABLE utilisateur ADD COLUMN profile_file_path VARCHAR(255) NULL AFTER ville');
        echo 'Colonne profile_file_path ajoutee aux utilisateurs.' . PHP_EOL;
    } else {
        echo 'La colonne profile_file_path existe deja.' . PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
