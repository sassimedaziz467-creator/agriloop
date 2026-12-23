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
    $userIdColumn = null;
    foreach ($columns as $column) {
        if ($column['Field'] === 'id') {
            $userIdColumn = $column;
            break;
        }
    }

    if ($userIdColumn === null
        || !preg_match('/^int(?:\(\d+\))?(?: unsigned)?$/i', (string) $userIdColumn['Type'])) {
        throw new RuntimeException('La table utilisateur doit avoir une colonne id de type INT.');
    }

    $userIdType = stripos((string) $userIdColumn['Type'], 'unsigned') === false
        ? 'INT'
        : 'INT UNSIGNED';
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS utilisateur_blocage (
            idUtilisateur {$userIdType} NOT NULL,
            idUtilisateurBloque {$userIdType} NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (idUtilisateur, idUtilisateurBloque),
            KEY idx_utilisateur_blocage_bloque (idUtilisateurBloque),
            CONSTRAINT fk_utilisateur_blocage_utilisateur
                FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_utilisateur_blocage_bloque
                FOREIGN KEY (idUtilisateurBloque) REFERENCES utilisateur(id)
                ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB"
    );

    echo "Migration de la liste de blocage terminee.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
