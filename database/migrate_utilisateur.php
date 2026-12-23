<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Ce script doit etre execute en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config.php';

try {
    $pdo = config::getConnexion();
    $columns = $pdo->query('SHOW COLUMNS FROM utilisateur')->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');

    if (!in_array('id', $columnNames, true) || !in_array('nom', $columnNames, true)) {
        throw new RuntimeException('La table utilisateur ne contient pas les colonnes id et nom attendues.');
    }

    $activeWasMissing = !in_array('actif', $columnNames, true);
    $definitions = [
        'prenom' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'email' => 'VARCHAR(180) NULL',
        'mot_de_passe' => 'VARCHAR(255) NULL',
        'telephone' => "VARCHAR(30) NOT NULL DEFAULT ''",
        'ville' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'role' => "ENUM('agriculteur', 'acheteur', 'administrateur') NOT NULL DEFAULT 'acheteur'",
        'actif' => 'BOOLEAN NOT NULL DEFAULT TRUE',
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ];

    foreach ($definitions as $name => $definition) {
        if (!in_array($name, $columnNames, true)) {
            $pdo->exec("ALTER TABLE utilisateur ADD COLUMN `{$name}` {$definition}");
        }
    }

    if ($activeWasMissing) {
        $pdo->exec('UPDATE utilisateur SET actif = 0');
    }

    $rows = $pdo->query(
        "SELECT id, email, mot_de_passe
         FROM utilisateur
         WHERE email IS NULL OR email = '' OR mot_de_passe IS NULL OR mot_de_passe = ''"
    )->fetchAll(PDO::FETCH_ASSOC);
    $update = $pdo->prepare(
        'UPDATE utilisateur SET email = :email, mot_de_passe = :mot_de_passe WHERE id = :id'
    );

    foreach ($rows as $row) {
        $update->execute([
            'email' => empty($row['email'])
                ? 'ancien-utilisateur-' . (int) $row['id'] . '@invalid.local'
                : $row['email'],
            'mot_de_passe' => empty($row['mot_de_passe'])
                ? password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)
                : $row['mot_de_passe'],
            'id' => $row['id'],
        ]);
    }

    $duplicateEmails = $pdo->query(
        'SELECT email FROM utilisateur GROUP BY email HAVING COUNT(*) > 1 LIMIT 1'
    )->fetchColumn();
    if ($duplicateEmails !== false) {
        throw new RuntimeException('Des adresses email sont en double. Corrigez-les avant de relancer la migration.');
    }

    $emailIndexes = $pdo->query('SHOW INDEX FROM utilisateur')->fetchAll(PDO::FETCH_ASSOC);
    $hasUniqueEmailIndex = false;
    foreach ($emailIndexes as $index) {
        if ($index['Column_name'] === 'email' && (int) $index['Non_unique'] === 0) {
            $hasUniqueEmailIndex = true;
            break;
        }
    }
    if (!$hasUniqueEmailIndex) {
        $pdo->exec('ALTER TABLE utilisateur ADD UNIQUE KEY uq_utilisateur_email (email)');
    }

    $nullableColumns = [];
    foreach ($pdo->query('SHOW COLUMNS FROM utilisateur')->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $nullableColumns[$column['Field']] = $column['Null'] === 'YES';
    }
    if ($nullableColumns['email']) {
        $pdo->exec('ALTER TABLE utilisateur MODIFY email VARCHAR(180) NOT NULL');
    }
    if ($nullableColumns['mot_de_passe']) {
        $pdo->exec('ALTER TABLE utilisateur MODIFY mot_de_passe VARCHAR(255) NOT NULL');
    }

    echo "Migration terminee. Les anciens comptes sont conserves mais desactives; les nouvelles inscriptions sont disponibles.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
