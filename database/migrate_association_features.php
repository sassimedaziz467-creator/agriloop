<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Cette migration doit etre executee en ligne de commande.\n");
    exit(1);
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getConnexion();

    $associationColumns = array_column($pdo->query('SHOW COLUMNS FROM association')->fetchAll(), 'Field');
    if (!in_array('objectif_mensuel_kg', $associationColumns, true)) {
        $pdo->exec(
            'ALTER TABLE association ADD COLUMN objectif_mensuel_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER capacite_kg'
        );
        echo 'Objectif mensuel ajoute aux associations.' . PHP_EOL;
    }

    $donColumns = array_column($pdo->query('SHOW COLUMNS FROM don')->fetchAll(), 'Field');
    if (!in_array('produit', $donColumns, true)) {
        $pdo->exec(
            "ALTER TABLE don ADD COLUMN produit VARCHAR(100) NOT NULL DEFAULT 'Non precise' AFTER quantite"
        );
        echo 'Produit ajoute aux dons existants (valeur initiale : Non precise).' . PHP_EOL;
    }

    $associationColumns = array_column($pdo->query('SHOW COLUMNS FROM association')->fetchAll(), 'Field');
    if (!in_array('produit_demande', $associationColumns, true)) {
        $pdo->exec(
            "ALTER TABLE association ADD COLUMN produit_demande VARCHAR(100) NOT NULL DEFAULT '' AFTER responsable"
        );
        echo 'Produit demande ajoute aux associations.' . PHP_EOL;
    }
    if (!in_array('quantite_demandee_kg', $associationColumns, true)) {
        $pdo->exec(
            'ALTER TABLE association ADD COLUMN quantite_demandee_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER produit_demande'
        );
        echo 'Quantite demandee ajoutee aux associations.' . PHP_EOL;
    }

    $associationColumns = array_column($pdo->query('SHOW COLUMNS FROM association')->fetchAll(), 'Field');
    if (in_array('besoin_kg', $associationColumns, true)) {
        $pdo->exec(
            'UPDATE association
             SET quantite_demandee_kg = besoin_kg
             WHERE TRIM(produit_demande) <> ""
               AND quantite_demandee_kg = 0
               AND besoin_kg > 0'
        );
    }

    $tableNames = array_map(
        static fn (array $table): string => (string) reset($table),
        $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM)
    );
    if (in_array('association_besoin', $tableNames, true)) {
        $multipleProducts = (int) $pdo->query(
            'SELECT COUNT(*) FROM (
                SELECT id_association
                FROM association_besoin
                GROUP BY id_association
                HAVING COUNT(*) > 1
            ) multiple_needs'
        )->fetchColumn();
        if ($multipleProducts > 0) {
            throw new RuntimeException(
                'Certaines associations ont plusieurs produits demandes. Regroupez-les manuellement avant de supprimer association_besoin.'
            );
        }

        $conflicts = (int) $pdo->query(
            'SELECT COUNT(*)
             FROM association_besoin n
             INNER JOIN association a ON a.id = n.id_association
             WHERE (TRIM(a.produit_demande) <> "" AND LOWER(a.produit_demande) <> LOWER(n.produit))
                OR (a.quantite_demandee_kg > 0
                    AND ABS(a.quantite_demandee_kg - n.quantite_demandee_kg) > 0.001)'
        )->fetchColumn();
        if ($conflicts > 0) {
            throw new RuntimeException(
                'Des besoins existants sont en conflit avec les champs directs de association. Aucune table n a ete supprimee.'
            );
        }

        $pdo->exec(
            'UPDATE association a
             INNER JOIN association_besoin n ON n.id_association = a.id
             SET a.produit_demande = CASE
                     WHEN TRIM(a.produit_demande) = "" THEN n.produit
                     ELSE a.produit_demande
                 END,
                 a.quantite_demandee_kg = CASE
                     WHEN a.quantite_demandee_kg = 0 THEN n.quantite_demandee_kg
                     ELSE a.quantite_demandee_kg
                 END'
        );

        $unmigratedNeeds = (int) $pdo->query(
            'SELECT COUNT(*)
             FROM association_besoin n
             INNER JOIN association a ON a.id = n.id_association
             WHERE TRIM(a.produit_demande) = ""
                OR LOWER(a.produit_demande) <> LOWER(n.produit)
                OR ABS(a.quantite_demandee_kg - n.quantite_demandee_kg) > 0.001'
        )->fetchColumn();
        if ($unmigratedNeeds > 0) {
            throw new RuntimeException(
                'Tous les besoins n ont pas pu etre migres. La table association_besoin est conservee.'
            );
        }

        if (in_array('besoin_kg', $associationColumns, true)) {
            $pdo->exec(
                'UPDATE association a
                 INNER JOIN association_besoin n ON n.id_association = a.id
                 SET a.besoin_kg = a.quantite_demandee_kg'
            );
        }
        $pdo->exec('DROP TABLE association_besoin');
        echo 'Besoins historiques migres; table association_besoin supprimee.' . PHP_EOL;
    }

    $indexes = array_column($pdo->query('SHOW INDEX FROM don')->fetchAll(), 'Key_name');
    if (!in_array('idx_don_assoc_produit_statut_retrait', $indexes, true)) {
        $pdo->exec(
            'CREATE INDEX idx_don_assoc_produit_statut_retrait ON don (id_association, produit, statut, date_retrait)'
        );
        echo 'Index de suivi des dons par produit ajoute.' . PHP_EOL;
    }

    echo 'Migration des fonctionnalites Association terminee.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erreur de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
