<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

try {
    $pdo = Database::getConnexion();
    foreach (['association', 'don'] as $table) {
        $columns = array_column($pdo->query('SHOW COLUMNS FROM ' . $table)->fetchAll(), 'Field');
        foreach (['latitude', 'longitude'] as $column) {
            if (!in_array($column, $columns, true)) {
                $pdo->exec(
                    'ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' DECIMAL(10,7) NULL'
                );
                echo 'Colonne ' . $table . '.' . $column . ' ajoutee.' . PHP_EOL;
            }
        }
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS don_rating (
            id_don INT UNSIGNED NOT NULL PRIMARY KEY,
            id_user INT UNSIGNED NOT NULL,
            note TINYINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_don_rating_don
                FOREIGN KEY (id_don) REFERENCES don(id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_don_rating_user
                FOREIGN KEY (id_user) REFERENCES utilisateur(id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            INDEX idx_don_rating_user (id_user),
            INDEX idx_don_rating_note (note)
        ) ENGINE=InnoDB'
    );

    echo 'Migration GPS et evaluations des donateurs terminee.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
