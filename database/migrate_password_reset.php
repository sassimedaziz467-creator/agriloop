<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getConnexion();
    $columns = $pdo->query('SHOW COLUMNS FROM utilisateur')->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    $definitions = [
        'password_reset_token_hash' => 'CHAR(64) NULL',
        'password_reset_expires_at' => 'DATETIME NULL',
        'password_reset_requested_at' => 'DATETIME NULL',
    ];

    foreach ($definitions as $name => $definition) {
        if (!in_array($name, $columnNames, true)) {
            $pdo->exec("ALTER TABLE utilisateur ADD COLUMN `{$name}` {$definition}");
        }
    }

    $indexes = $pdo->query('SHOW INDEX FROM utilisateur')->fetchAll(PDO::FETCH_ASSOC);
    $hasTokenIndex = false;
    foreach ($indexes as $index) {
        if ($index['Key_name'] === 'uq_utilisateur_reset_token_hash') {
            $hasTokenIndex = true;
            break;
        }
    }
    if (!$hasTokenIndex) {
        $pdo->exec(
            'ALTER TABLE utilisateur
             ADD UNIQUE KEY uq_utilisateur_reset_token_hash (password_reset_token_hash)'
        );
    }

    echo "Migration de recuperation du mot de passe terminee.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
