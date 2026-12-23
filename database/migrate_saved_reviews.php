<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

function savedReviewIdType(PDO $pdo, string $table): string
{
    $columns = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        if ($column['Field'] === 'id') {
            $type = (string) $column['Type'];
            if (!preg_match('/^int(?:\(\d+\))?(?: unsigned)?$/i', $type)) {
                throw new RuntimeException("La colonne id de {$table} doit etre de type INT.");
            }
            return stripos($type, 'unsigned') === false ? 'INT' : 'INT UNSIGNED';
        }
    }

    throw new RuntimeException("La table {$table} ne contient pas de colonne id.");
}

try {
    $pdo = Database::getConnexion();
    $userIdType = savedReviewIdType($pdo, 'utilisateur');
    $reviewIdType = savedReviewIdType($pdo, 'avis');
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS avis_enregistre (
            idUtilisateur {$userIdType} NOT NULL,
            idAvis {$reviewIdType} NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (idUtilisateur, idAvis),
            KEY idx_avis_enregistre_avis (idAvis),
            CONSTRAINT fk_avis_enregistre_utilisateur
                FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_avis_enregistre_avis
                FOREIGN KEY (idAvis) REFERENCES avis(id)
                ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB"
    );

    echo "Migration des avis enregistres terminee.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
