<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

try {
    $pdo = Database::getConnexion();
    $columns = array_column($pdo->query('SHOW COLUMNS FROM association')->fetchAll(), 'Field');
    foreach ([
        'besoin_kg' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER id_user',
        'capacite_kg' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER besoin_kg',
    ] as $column => $definition) {
        if (!in_array($column, $columns, true)) {
            $pdo->exec('ALTER TABLE association ADD COLUMN ' . $column . ' ' . $definition);
            echo 'Colonne association.' . $column . ' ajoutee.' . PHP_EOL;
        }
    }

    $statusColumn = $pdo->query("SHOW COLUMNS FROM don LIKE 'statut'")->fetch();
    $statusType = $statusColumn ? (string) $statusColumn['Type'] : '';
    if (
        !$statusColumn
        || strpos($statusType, "'expire'") === false
        || strpos($statusType, "'termine'") === false
    ) {
        $pdo->exec(
            "ALTER TABLE don MODIFY statut ENUM('en_attente', 'confirme', 'annule', 'expire', 'termine') NOT NULL DEFAULT 'en_attente'"
        );
        echo 'Statuts expire et termine ajoutes a la table don.' . PHP_EOL;
    }

    $indexes = array_column($pdo->query('SHOW INDEX FROM don')->fetchAll(), 'Key_name');
    if (!in_array('idx_don_statut_date_retrait', $indexes, true)) {
        $pdo->exec('CREATE INDEX idx_don_statut_date_retrait ON don (statut, date_retrait)');
        echo 'Index d expiration ajoute.' . PHP_EOL;
    }

    echo 'Migration des fonctionnalites de don terminee.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
