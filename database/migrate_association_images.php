<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getConnexion();
    $columns = array_column($pdo->query('SHOW COLUMNS FROM association')->fetchAll(), 'Field');
    if (!in_array('image_path', $columns, true)) {
        $pdo->exec('ALTER TABLE association ADD COLUMN image_path VARCHAR(255) NULL AFTER responsable');
        echo 'Colonne image_path ajoutee aux associations.' . PHP_EOL;
    } else {
        echo 'La colonne image_path existe deja.' . PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
