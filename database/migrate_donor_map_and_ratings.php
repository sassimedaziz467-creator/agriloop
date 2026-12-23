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

    $donColumns = array_column($pdo->query('SHOW COLUMNS FROM don')->fetchAll(), 'Field');
    foreach ([
        'rating_user_id' => 'INT UNSIGNED NULL',
        'rating_note' => 'TINYINT UNSIGNED NULL',
        'rating_created_at' => 'TIMESTAMP NULL DEFAULT NULL',
    ] as $column => $definition) {
        if (!in_array($column, $donColumns, true)) {
            $pdo->exec('ALTER TABLE don ADD COLUMN ' . $column . ' ' . $definition);
            echo 'Colonne don.' . $column . ' ajoutee.' . PHP_EOL;
        }
    }

    $indexes = array_column($pdo->query('SHOW INDEX FROM don')->fetchAll(), 'Key_name');
    if (!in_array('idx_don_rating_user', $indexes, true)) {
        $pdo->exec('CREATE INDEX idx_don_rating_user ON don (rating_user_id)');
    }

    $foreignKey = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = "don"
           AND COLUMN_NAME = "rating_user_id"
           AND REFERENCED_TABLE_NAME = "utilisateur"'
    );
    $foreignKey->execute();
    if ((int) $foreignKey->fetchColumn() === 0) {
        $pdo->exec(
            'ALTER TABLE don
             ADD CONSTRAINT fk_don_rating_user_inline
             FOREIGN KEY (rating_user_id) REFERENCES utilisateur(id)
             ON UPDATE CASCADE ON DELETE SET NULL'
        );
    }

    $legacyTable = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "don_rating"'
    );
    $legacyTable->execute();
    if ((int) $legacyTable->fetchColumn() > 0) {
        $legacyColumns = array_column(
            $pdo->query('SHOW COLUMNS FROM don_rating')->fetchAll(),
            'Field'
        );
        foreach (['id_don', 'id_user', 'note', 'created_at'] as $column) {
            if (!in_array($column, $legacyColumns, true)) {
                throw new RuntimeException(
                    'La table don_rating ne contient pas toutes les colonnes attendues; elle est conservee.'
                );
            }
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec(
                'UPDATE don d
                 INNER JOIN don_rating r ON r.id_don = d.id
                 SET d.rating_user_id = r.id_user,
                     d.rating_note = r.note,
                     d.rating_created_at = r.created_at'
            );
            $mismatches = (int) $pdo->query(
                'SELECT COUNT(*)
                 FROM don_rating r
                 LEFT JOIN don d ON d.id = r.id_don
                 WHERE d.id IS NULL
                    OR NOT (d.rating_user_id <=> r.id_user)
                    OR NOT (d.rating_note <=> r.note)
                    OR NOT (d.rating_created_at <=> r.created_at)'
            )->fetchColumn();
            if ($mismatches > 0) {
                throw new RuntimeException(
                    'Certaines evaluations n ont pas ete copiees correctement; don_rating est conservee.'
                );
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        $pdo->exec('DROP TABLE don_rating');
        echo 'Evaluations copiees dans don; ancienne table don_rating supprimee.' . PHP_EOL;
    }

    echo 'Migration GPS et evaluations integrees terminee.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
