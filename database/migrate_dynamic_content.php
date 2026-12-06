<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Ce script doit etre execute en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config.php';

function tableColumns(PDO $pdo, string $table): array
{
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $columns = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $columns[$column['Field']] = $column['Type'];
    }
    return $columns;
}

function addMissingColumns(PDO $pdo, string $table, array $columns, array $definitions): array
{
    foreach ($definitions as $name => $definition) {
        if (!array_key_exists($name, $columns)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}");
            $columns[$name] = $definition;
        }
    }
    return $columns;
}

function ensureUniqueIndex(PDO $pdo, string $table, string $name, array $expectedColumns): void
{
    $indexes = $pdo->query("SHOW INDEX FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    $grouped = [];
    foreach ($indexes as $index) {
        $key = $index['Key_name'];
        $grouped[$key]['unique'] = (int) $index['Non_unique'] === 0;
        $grouped[$key]['columns'][(int) $index['Seq_in_index']] = $index['Column_name'];
    }

    foreach ($grouped as $index) {
        ksort($index['columns']);
        if ($index['unique'] && array_values($index['columns']) === $expectedColumns) {
            return;
        }
    }

    if (isset($grouped[$name])) {
        throw new RuntimeException("L'index {$name} existe avec une structure inattendue.");
    }

    $columns = implode(', ', array_map(
        static fn(string $column): string => "`{$column}`",
        $expectedColumns
    ));
    $pdo->exec("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$name}` ({$columns})");
}

function signedIntegerType(string $columnType): string
{
    return stripos($columnType, 'unsigned') !== false ? 'INT UNSIGNED' : 'INT';
}

function ensureNullableUserReference(PDO $pdo, string $table, string $userIdType): void
{
    $pdo->exec("ALTER TABLE `{$table}` MODIFY idAuteur {$userIdType} NULL");
    $stmt = $pdo->prepare(
        'SELECT k.CONSTRAINT_NAME, r.DELETE_RULE
         FROM information_schema.KEY_COLUMN_USAGE k
         INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
            ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
           AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
           AND r.TABLE_NAME = k.TABLE_NAME
         WHERE k.TABLE_SCHEMA = DATABASE()
           AND k.TABLE_NAME = :table_name
           AND k.COLUMN_NAME = :column_name
           AND k.REFERENCED_TABLE_NAME = :referenced_table'
    );
    $stmt->execute([
        'table_name' => $table,
        'column_name' => 'idAuteur',
        'referenced_table' => 'utilisateur',
    ]);
    $constraints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($constraints as $constraint) {
        if ($constraint['DELETE_RULE'] === 'SET NULL') {
            return;
        }
        $name = str_replace('`', '``', $constraint['CONSTRAINT_NAME']);
        $pdo->exec("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
    }

    $constraintName = 'fk_' . $table . '_user';
    $pdo->exec(
        "ALTER TABLE `{$table}`
         ADD CONSTRAINT `{$constraintName}` FOREIGN KEY (idAuteur)
         REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL"
    );
}

try {
    $pdo = config::getConnexion();
    $userColumns = tableColumns($pdo, 'utilisateur');
    if (!isset($userColumns['id'])) {
        throw new RuntimeException("La table utilisateur ne contient pas la colonne id.");
    }
    $userIdType = signedIntegerType($userColumns['id']);
    $tableExists = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
    );
    $tableExists->execute(['table_name' => 'association']);
    $associationCreated = (int) $tableExists->fetchColumn() === 0;
    if ($associationCreated) {
        $pdo->exec(
            "CREATE TABLE association (
                id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(150) NOT NULL,
                domaine VARCHAR(100) NOT NULL,
                ville VARCHAR(100) NOT NULL,
                telephone VARCHAR(30) NOT NULL,
                email VARCHAR(180) NOT NULL,
                responsable VARCHAR(150) NOT NULL,
                statut ENUM('en_attente', 'active', 'inactive') NOT NULL DEFAULT 'en_attente',
                id_user {$userIdType} NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_association_email (email),
                CONSTRAINT fk_association_user FOREIGN KEY (id_user)
                    REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB"
        );
        $insertAssociation = $pdo->prepare(
            'INSERT IGNORE INTO association (nom, domaine, ville, telephone, email, responsable)
             VALUES (:nom, :domaine, :ville, :telephone, :email, :responsable)'
        );
        foreach ([
            ['Solidarite rurale', 'Alimentation solidaire', 'Tunis', '22111222', 'contact@solidarite-rurale.tn', 'Nadia Ben Salem'],
            ['Terre partagee', 'Agriculture', 'Sousse', '23777888', 'contact@terre-partagee.tn', 'Walid Trabelsi'],
        ] as $association) {
            $insertAssociation->execute([
                'nom' => $association[0],
                'domaine' => $association[1],
                'ville' => $association[2],
                'telephone' => $association[3],
                'email' => $association[4],
                'responsable' => $association[5],
            ]);
        }
    }

    $tableExists->execute(['table_name' => 'don']);
    if ((int) $tableExists->fetchColumn() === 0) {
        $pdo->exec(
            "CREATE TABLE don (
                id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
                quantite FLOAT NOT NULL,
                date_retrait DATE NOT NULL,
                remarque TEXT NULL,
                statut ENUM('en_attente', 'confirme', 'annule') NOT NULL DEFAULT 'en_attente',
                id_association {$userIdType} NOT NULL,
                id_user {$userIdType} NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_don_association FOREIGN KEY (id_association)
                    REFERENCES association(id) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_don_user FOREIGN KEY (id_user)
                    REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB"
        );
    }

    try {
        $offerColumns = tableColumns($pdo, 'offre');
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '42S02') {
            throw $exception;
        }
        $pdo->exec(
            "CREATE TABLE offre (
                id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $offerColumns = tableColumns($pdo, 'offre');
    }
    if (!isset($offerColumns['id'], $offerColumns['nom'])) {
        throw new RuntimeException("La table offre doit contenir les colonnes id et nom.");
    }
    $offerIdType = signedIntegerType($offerColumns['id']);
    $offerColumns = addMissingColumns($pdo, 'offre', $offerColumns, [
        'actif' => 'BOOLEAN NOT NULL DEFAULT TRUE',
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
    ]);

    try {
        $reviewColumns = tableColumns($pdo, 'avis');
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '42S02') {
            throw $exception;
        }
        $pdo->exec(
            "CREATE TABLE avis (
                id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
                titre VARCHAR(150) NOT NULL,
                note TINYINT UNSIGNED NOT NULL,
                fraicheur TINYINT UNSIGNED NOT NULL,
                commentaire TEXT NOT NULL,
                date_avis DATE NOT NULL DEFAULT (CURRENT_DATE),
                statut VARCHAR(20) NOT NULL DEFAULT 'publie',
                idOffre {$offerIdType} NOT NULL,
                idAuteur {$userIdType} NULL,
                CONSTRAINT fk_avis_offre FOREIGN KEY (idOffre)
                    REFERENCES offre(id) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_avis_user FOREIGN KEY (idAuteur)
                    REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB"
        );
        $reviewColumns = tableColumns($pdo, 'avis');
    }
    foreach (['id', 'titre', 'note', 'fraicheur', 'commentaire', 'idOffre', 'idAuteur'] as $required) {
        if (!isset($reviewColumns[$required])) {
            throw new RuntimeException("La table avis ne contient pas la colonne {$required} attendue.");
        }
    }
    $reviewIdType = signedIntegerType($reviewColumns['id']);
    $reviewColumns = addMissingColumns($pdo, 'avis', $reviewColumns, [
        'auteur_affiche' => 'VARCHAR(120) NULL',
        'image_path' => 'VARCHAR(64) NULL',
        'legacy_source' => 'VARCHAR(64) NULL',
        'legacy_id' => 'VARCHAR(191) NULL',
        'likes_importes' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'votes_positifs_importes' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'votes_negatifs_importes' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
    ]);

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS avis_commentaire (
            id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
            idAvis {$reviewIdType} NOT NULL,
            idAuteur {$userIdType} NULL,
            texte TEXT NOT NULL,
            auteur_affiche VARCHAR(120) NULL,
            legacy_source VARCHAR(64) NULL,
            legacy_id VARCHAR(191) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_avis_commentaire_avis FOREIGN KEY (idAvis)
                REFERENCES avis(id) ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_avis_commentaire_user FOREIGN KEY (idAuteur)
                REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
        ) ENGINE=InnoDB"
    );
    $commentColumns = tableColumns($pdo, 'avis_commentaire');
    $commentColumns = addMissingColumns($pdo, 'avis_commentaire', $commentColumns, [
        'auteur_affiche' => 'VARCHAR(120) NULL',
        'legacy_source' => 'VARCHAR(64) NULL',
        'legacy_id' => 'VARCHAR(191) NULL',
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
    ]);

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS avis_reaction (
            idAvis {$reviewIdType} NOT NULL,
            idAuteur {$userIdType} NOT NULL,
            aime BOOLEAN NOT NULL DEFAULT FALSE,
            vote ENUM('up', 'down') NULL,
            PRIMARY KEY (idAvis, idAuteur),
            CONSTRAINT fk_avis_reaction_avis FOREIGN KEY (idAvis)
                REFERENCES avis(id) ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_avis_reaction_user FOREIGN KEY (idAuteur)
                REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB"
    );

    try {
        $reportColumns = tableColumns($pdo, 'signalement');
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '42S02') {
            throw $exception;
        }
        $pdo->exec(
            "CREATE TABLE signalement (
                id {$userIdType} NOT NULL AUTO_INCREMENT PRIMARY KEY,
                motif VARCHAR(20) NOT NULL,
                description TEXT NOT NULL,
                auteur VARCHAR(100) NOT NULL,
                date_signalement DATE NOT NULL DEFAULT (CURRENT_DATE),
                statut VARCHAR(20) NOT NULL DEFAULT 'attente',
                idAvis {$reviewIdType} NOT NULL,
                idAuteur {$userIdType} NULL,
                legacy_source VARCHAR(64) NULL,
                legacy_id VARCHAR(191) NULL,
                CONSTRAINT fk_signalement_avis FOREIGN KEY (idAvis)
                    REFERENCES avis(id) ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_signalement_user FOREIGN KEY (idAuteur)
                    REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB"
        );
        $reportColumns = tableColumns($pdo, 'signalement');
    }
    foreach (['id', 'motif', 'description', 'auteur', 'idAvis'] as $required) {
        if (!isset($reportColumns[$required])) {
            throw new RuntimeException("La table signalement ne contient pas la colonne {$required} attendue.");
        }
    }
    $reportColumns = addMissingColumns($pdo, 'signalement', $reportColumns, [
        'idAuteur' => "{$userIdType} NULL",
        'legacy_source' => 'VARCHAR(64) NULL',
        'legacy_id' => 'VARCHAR(191) NULL',
    ]);

    ensureNullableUserReference($pdo, 'avis', $userIdType);
    ensureNullableUserReference($pdo, 'avis_commentaire', $userIdType);
    ensureNullableUserReference($pdo, 'signalement', $userIdType);

    $pdo->exec('UPDATE avis SET idAuteur = NULL WHERE legacy_id IS NOT NULL');
    $pdo->exec('UPDATE avis_commentaire SET idAuteur = NULL WHERE legacy_id IS NOT NULL');
    $pdo->exec('UPDATE signalement SET idAuteur = NULL WHERE legacy_id IS NOT NULL');

    $offerDuplicate = $pdo->query(
        'SELECT nom FROM offre GROUP BY nom HAVING COUNT(*) > 1 LIMIT 1'
    )->fetchColumn();
    if ($offerDuplicate !== false) {
        throw new RuntimeException('Des offres portent le meme nom. Corrigez les doublons avant de relancer la migration.');
    }
    ensureUniqueIndex($pdo, 'offre', 'uq_offre_nom', ['nom']);
    ensureUniqueIndex($pdo, 'avis', 'uq_avis_legacy_source', ['legacy_source', 'legacy_id']);
    ensureUniqueIndex($pdo, 'avis_commentaire', 'uq_avis_commentaire_legacy_source', ['legacy_source', 'legacy_id']);
    ensureUniqueIndex($pdo, 'signalement', 'uq_signalement_legacy_source', ['legacy_source', 'legacy_id']);

    $insertOffer = $pdo->prepare('INSERT IGNORE INTO offre (nom) VALUES (:nom)');
    foreach (['Tomates bio', 'Pommes de terre', 'Oranges'] as $name) {
        $insertOffer->execute(['nom' => $name]);
    }

    echo "Migration terminee. Offres, avis, commentaires, reactions et signalements utilisent MySQL.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
