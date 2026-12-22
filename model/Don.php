<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/LocationCoordinates.php';

final class Don
{
    private const TRANSITIONS = [
        'confirme' => ['en_attente'],
        'annule' => ['en_attente', 'confirme'],
        'termine' => ['confirme'],
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public static function createWithDatabase(): self
    {
        return new self(Database::getConnexion());
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO don
                (quantite, produit, date_retrait, date_consommation, remarque, statut,
                 latitude, longitude, id_association, id_user)
                VALUES
                (:quantite, :produit, :date_retrait, :date_consommation, :remarque, :statut,
                 :latitude, :longitude, :id_association, :id_user)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'quantite' => $data['quantite'],
            'produit' => $data['produit'],
            'date_retrait' => $data['date_retrait'],
            'date_consommation' => $data['date_consommation'],
            'remarque' => $data['remarque'],
            'statut' => $data['statut'] ?? 'en_attente',
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'id_association' => $data['id_association'],
            'id_user' => $data['id_user'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function allWithJointure(string|array|null $filter = null): array
    {
        $sql = 'SELECT d.*,
                       a.nom AS association_nom,
                       a.responsable AS association_responsable,
                       u.nom AS agriculteur_nom,
                       u.prenom AS agriculteur_prenom
                FROM don d
                INNER JOIN association a ON a.id = d.id_association
                INNER JOIN utilisateur u ON u.id = d.id_user';

        $params = [];
        $conditions = [];
        if (is_string($filter) && $filter !== '') {
            $conditions[] = 'd.statut = :statut';
            $params['statut'] = $filter;
        } elseif (is_array($filter)) {
            if (($filter['statut'] ?? '') !== '') {
                $conditions[] = 'd.statut = :statut';
                $params['statut'] = $filter['statut'];
            }
            if (($filter['date_from'] ?? '') !== '') {
                $conditions[] = 'd.date_retrait >= :date_from';
                $params['date_from'] = $filter['date_from'];
            }
            if (($filter['date_to'] ?? '') !== '') {
                $conditions[] = 'd.date_retrait <= :date_to';
                $params['date_to'] = $filter['date_to'];
            }
            if (($filter['q'] ?? '') !== '') {
                $conditions[] = '(d.produit LIKE :search_product OR a.nom LIKE :search_association
                    OR u.nom LIKE :search_last_name OR u.prenom LIKE :search_first_name)';
                foreach (['search_product', 'search_association', 'search_last_name', 'search_first_name'] as $key) {
                    $params[$key] = '%' . $filter['q'] . '%';
                }
            }
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        if (is_array($filter)) {
            $sql .= ' ORDER BY ' . $this->filterSort($filter['sort'] ?? 'created_desc');
        } else {
            $sql .= ' ORDER BY d.created_at DESC, d.id DESC';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function filterSort(string $sort): string
    {
        return [
            'created_desc' => 'd.created_at DESC, d.id DESC',
            'created_asc' => 'd.created_at ASC, d.id ASC',
            'date_asc' => 'd.date_retrait ASC, d.id ASC',
            'date_desc' => 'd.date_retrait DESC, d.id DESC',
            'quantity_asc' => 'd.quantite ASC, d.id ASC',
            'quantity_desc' => 'd.quantite DESC, d.id DESC',
            'product_asc' => 'd.produit ASC, d.id DESC',
            'status_asc' => 'd.statut ASC, d.created_at DESC',
        ][$sort] ?? 'd.created_at DESC, d.id DESC';
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT d.*,
                       a.nom AS association_nom
                FROM don d
                INNER JOIN association a ON a.id = d.id_association
                WHERE d.id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*, a.nom AS association_nom
             FROM don d
             INNER JOIN association a ON a.id = d.id_association
             WHERE d.id = :id AND d.id_user = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function farmerHistory(int $userId, array $filters): array
    {
        $conditions = ['d.id_user = :user_id'];
        $params = ['user_id' => $userId];
        if ($filters['statut'] !== '') {
            $conditions[] = 'd.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'd.date_retrait >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'd.date_retrait <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        if ($filters['q'] !== '') {
            $conditions[] = '(d.produit LIKE :search OR a.nom LIKE :search_again
                OR d.remarque LIKE :search_remarque)';
            $search = '%' . $filters['q'] . '%';
            $params['search'] = $search;
            $params['search_again'] = $search;
            $params['search_remarque'] = $search;
        }
        $orderBy = [
            'created_desc' => 'd.created_at DESC, d.id DESC',
            'created_asc' => 'd.created_at ASC, d.id ASC',
            'date_asc' => 'd.date_retrait ASC, d.id ASC',
            'date_desc' => 'd.date_retrait DESC, d.id DESC',
            'quantity_asc' => 'd.quantite ASC, d.id ASC',
            'quantity_desc' => 'd.quantite DESC, d.id DESC',
            'product_asc' => 'd.produit ASC, d.id DESC',
            'status_asc' => 'd.statut ASC, d.created_at DESC',
        ][$filters['sort']] ?? 'd.created_at DESC, d.id DESC';
        $sql = 'SELECT d.*, a.nom AS association_nom
                FROM don d
                INNER JOIN association a ON a.id = d.id_association
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY ' . $orderBy;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function offersForBuyer(int $buyerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.produit, d.quantite, d.date_retrait, d.date_consommation,
                    d.statut, d.latitude AS donor_latitude, d.longitude AS donor_longitude,
                    a.id AS association_id, a.nom AS association_nom, a.ville AS association_ville,
                    a.latitude AS association_latitude, a.longitude AS association_longitude,
                    u.id AS donor_id, u.nom AS donor_nom, u.prenom AS donor_prenom,
                    u.ville AS donor_ville,
                    COALESCE(ratings.average_rating, 0) AS donor_average_rating,
                    COALESCE(ratings.rating_count, 0) AS donor_rating_count,
                    my_rating.note AS my_rating
             FROM don d
             INNER JOIN association a ON a.id = d.id_association
             INNER JOIN utilisateur u ON u.id = d.id_user
             LEFT JOIN (
                 SELECT donor.id_user, AVG(r.note) AS average_rating, COUNT(*) AS rating_count
                 FROM don_rating r
                 INNER JOIN don donor ON donor.id = r.id_don
                 GROUP BY donor.id_user
             ) ratings ON ratings.id_user = d.id_user
             LEFT JOIN don_rating my_rating
                ON my_rating.id_don = d.id AND my_rating.id_user = :rating_user_id
             WHERE a.id_user = :association_owner_id
               AND (d.statut = "termine"
                    OR (a.statut = "active" AND d.statut IN ("en_attente", "confirme")))
             ORDER BY d.date_retrait ASC, d.id DESC'
        );
        $stmt->execute([
            'rating_user_id' => $buyerId,
            'association_owner_id' => $buyerId,
        ]);
        $offers = $stmt->fetchAll();

        foreach ($offers as &$offer) {
            $offer['distance_km'] = LocationCoordinates::distanceKm(
                $offer['donor_latitude'],
                $offer['donor_longitude'],
                $offer['association_latitude'],
                $offer['association_longitude']
            );
        }
        unset($offer);

        return $offers;
    }

    public function donorLeaderboard(): array
    {
        $rows = $this->pdo->query(
            'SELECT u.id AS donor_id, u.nom, u.prenom, u.ville,
                    COALESCE(completed.completed_kg, 0) AS completed_kg,
                    COALESCE(completed.completed_count, 0) AS completed_count,
                    COALESCE(ratings.average_rating, 0) AS average_rating,
                    COALESCE(ratings.rating_count, 0) AS rating_count
             FROM utilisateur u
             LEFT JOIN (
                 SELECT id_user, SUM(quantite) AS completed_kg, COUNT(*) AS completed_count
                 FROM don
                 WHERE statut = "termine"
                 GROUP BY id_user
             ) completed ON completed.id_user = u.id
             LEFT JOIN (
                 SELECT donor.id_user, AVG(r.note) AS average_rating, COUNT(*) AS rating_count
                 FROM don_rating r
                 INNER JOIN don donor ON donor.id = r.id_don
                 GROUP BY donor.id_user
             ) ratings ON ratings.id_user = u.id
             WHERE u.role = "agriculteur" AND u.actif = 1
               AND COALESCE(completed.completed_count, 0) > 0'
        )->fetchAll();
        $quantities = array_map(
            static fn (array $row): float => (float) $row['completed_kg'],
            $rows
        );
        $maxQuantity = $quantities ? max($quantities) : 0.0;

        foreach ($rows as &$row) {
            $ratingPoints = (float) $row['rating_count'] > 0
                ? ((float) $row['average_rating'] / 5) * 60
                : 0;
            $quantityPoints = $maxQuantity > 0
                ? ((float) $row['completed_kg'] / $maxQuantity) * 40
                : 0;
            $row['score'] = round($ratingPoints + $quantityPoints, 1);
        }
        unset($row);

        usort($rows, static function (array $first, array $second): int {
            return ($second['score'] <=> $first['score'])
                ?: ((float) $second['completed_kg'] <=> (float) $first['completed_kg'])
                ?: ((float) $second['average_rating'] <=> (float) $first['average_rating'])
                ?: strcmp($first['nom'], $second['nom']);
        });

        return $rows;
    }

    public function rateDonor(int $donationId, int $buyerId, int $rating): bool
    {
        $check = $this->pdo->prepare(
            'SELECT d.id
             FROM don d
             INNER JOIN association a ON a.id = d.id_association
             WHERE d.id = :donation_id AND d.statut = "termine"
               AND a.id_user = :buyer_id'
        );
        $check->execute(['donation_id' => $donationId, 'buyer_id' => $buyerId]);
        if (!$check->fetchColumn()) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO don_rating (id_don, id_user, note)
             VALUES (:donation_id, :buyer_id, :rating)
             ON DUPLICATE KEY UPDATE note = VALUES(note)'
        );

        return $stmt->execute([
            'donation_id' => $donationId,
            'buyer_id' => $buyerId,
            'rating' => $rating,
        ]);
    }

    public function productsDemandesParAssociation(): array
    {
        $rows = $this->donationNeeds();
        $products = [];
        foreach ($rows as $row) {
            $products[(string) $row['association_id']] = [(string) $row['produit']];
        }

        return $products;
    }

    public function donationNeeds(): array
    {
        return $this->pdo->query(
            'SELECT a.id AS association_id, a.nom AS association_nom, a.ville AS association_ville,
                    a.produit_demande AS produit,
                    a.quantite_demandee_kg,
                    a.capacite_kg AS capacite_totale_kg,
                    GREATEST(a.capacite_kg - COALESCE(SUM(CASE
                        WHEN d.statut IN ("en_attente", "confirme", "termine")
                         AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                         AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")
                        THEN d.quantite ELSE 0 END), 0), 0) AS capacite_mensuelle_kg,
                    GREATEST(a.quantite_demandee_kg - COALESCE(SUM(CASE
                        WHEN d.statut IN ("en_attente", "confirme", "termine")
                         AND LOWER(d.produit) = LOWER(a.produit_demande)
                        THEN d.quantite ELSE 0 END), 0), 0) AS quantite_restante_kg
             FROM association a
             LEFT JOIN don d ON d.id_association = a.id
             WHERE a.statut = "active" AND a.capacite_kg > 0
               AND TRIM(a.produit_demande) <> ""
             GROUP BY a.id
             HAVING quantite_restante_kg > 0 AND capacite_mensuelle_kg > 0
             ORDER BY a.ville, a.nom'
        )->fetchAll();
    }

    public function updateForUser(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            '            UPDATE don SET id_association = :association_id, produit = :produit,
                quantite = :quantite, date_retrait = :date_retrait,
               date_consommation = :date_consommation, remarque = :remarque,
               latitude = :latitude, longitude = :longitude
             WHERE id = :id AND id_user = :user_id AND statut = "en_attente"'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'association_id' => $data['id_association'],
            'produit' => $data['produit'],
            'quantite' => $data['quantite'],
            'date_retrait' => $data['date_retrait'],
            'date_consommation' => $data['date_consommation'],
            'remarque' => $data['remarque'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ]);

        if ($stmt->rowCount() === 1) {
            return true;
        }
        $current = $this->findForUser($id, $userId);

        return $current !== null && $current['statut'] === 'en_attente';
    }

    public function cancelForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE don SET statut = "annule"
             WHERE id = :id AND id_user = :user_id AND statut = "en_attente"'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return $stmt->rowCount() === 1;
    }

    public function canOfferToAssociation(
        int $associationId,
        string $product,
        float $quantity,
        string $pickupDate,
        ?int $excludeDonationId = null
    ): bool {
        $stmt = $this->pdo->prepare(
            'SELECT a.produit_demande, a.quantite_demandee_kg, a.capacite_kg,
                COALESCE(SUM(CASE
                    WHEN d.statut IN ("en_attente", "confirme", "termine")
                     AND LOWER(d.produit) = LOWER(a.produit_demande)
                    THEN d.quantite ELSE 0 END), 0) AS reserved_need_kg,
                COALESCE(SUM(CASE
                    WHEN d.statut IN ("en_attente", "confirme", "termine")
                     AND d.date_retrait >= DATE_FORMAT(:pickup_month_start, "%Y-%m-01")
                     AND d.date_retrait < DATE_ADD(DATE_FORMAT(:pickup_month_end, "%Y-%m-01"), INTERVAL 1 MONTH)
                    THEN d.quantite ELSE 0 END), 0) AS reserved_capacity_kg
             FROM association a
             LEFT JOIN don d ON d.id_association = a.id
                AND (:exclude_id_null IS NULL OR d.id <> :exclude_id_value)
             WHERE a.id = :association_id AND a.statut = "active"
               AND LOWER(a.produit_demande) = LOWER(:product)
             GROUP BY a.id'
        );
        $month = substr($pickupDate, 0, 7) . '-01';
        $stmt->execute([
            'pickup_month_start' => $month,
            'pickup_month_end' => $month,
            'exclude_id_null' => $excludeDonationId,
            'exclude_id_value' => $excludeDonationId,
            'association_id' => $associationId,
            'product' => $product,
        ]);
        $association = $stmt->fetch();
        if (!$association) {
            return false;
        }

        $remainingNeed = (float) $association['quantite_demandee_kg'] - (float) $association['reserved_need_kg'];
        $remainingCapacity = (float) $association['capacite_kg'] - (float) $association['reserved_capacity_kg'];

        return $quantity <= $remainingNeed && $quantity <= $remainingCapacity;
    }

    public function update(int $id, array $data): bool
    {
        $current = $this->find($id);
        if (!$current) {
            return false;
        }
        $sql = 'UPDATE don SET
                    produit = :produit,
                    quantite = :quantite,
                    date_retrait = :date_retrait,
                    date_consommation = :date_consommation,
                    remarque = :remarque,
                    latitude = :latitude,
                    longitude = :longitude,
                    id_association = :id_association
                WHERE id = :id AND statut IN ("en_attente", "confirme")';
        $stmt = $this->pdo->prepare($sql);
        $executed = $stmt->execute([
            'id' => $id,
            'produit' => $data['produit'] ?? $current['produit'],
            'quantite' => $data['quantite'],
            'date_retrait' => $data['date_retrait'],
            'date_consommation' => $data['date_consommation'] ?? $current['date_consommation'],
            'remarque' => $data['remarque'],
            'latitude' => $data['latitude'] ?? $current['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? $current['longitude'] ?? null,
            'id_association' => $data['id_association'],
        ]);

        if (!$executed || $stmt->rowCount() > 0) {
            return $executed;
        }

        $check = $this->pdo->prepare(
            'SELECT 1 FROM don WHERE id = :id AND statut IN ("en_attente", "confirme")'
        );
        $check->execute(['id' => $id]);

        return (bool) $check->fetchColumn();
    }

    public function updateStatut(int $id, string $statut): bool
    {
        $allowedSources = self::TRANSITIONS[$statut] ?? null;
        if ($allowedSources === null) {
            return false;
        }

        $this->expirePending();
        $placeholders = implode(', ', array_fill(0, count($allowedSources), '?'));
        $sql = 'UPDATE don SET statut = ? WHERE id = ? AND statut IN (' . $placeholders . ')';
        if ($statut === 'confirme') {
            $sql .= ' AND date_retrait >= CURRENT_DATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$statut, $id], $allowedSources));

        return $stmt->rowCount() === 1;
    }

    public function expirePending(): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE don
             SET statut = "expire"
             WHERE statut = "en_attente" AND date_retrait < CURRENT_DATE'
        );
        $stmt->execute();

        return $stmt->rowCount();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM don WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function stats(?array $filters = null): array
    {
        $conditions = [];
        $params = [];
        if (($filters['statut'] ?? '') !== '') {
            $conditions[] = 'statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conditions[] = 'date_retrait >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conditions[] = 'date_retrait <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        if (($filters['q'] ?? '') !== '') {
            $conditions[] = 'id IN (
                SELECT d.id FROM don d
                INNER JOIN association a ON a.id = d.id_association
                INNER JOIN utilisateur u ON u.id = d.id_user
                WHERE d.produit LIKE :search_product OR a.nom LIKE :search_association
                   OR u.nom LIKE :search_last_name OR u.prenom LIKE :search_first_name
            )';
            foreach (['search_product', 'search_association', 'search_last_name', 'search_first_name'] as $key) {
                $params[$key] = '%' . $filters['q'] . '%';
            }
        }
        $sql = 'SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(statut = "en_attente"), 0) AS en_attente,
                    COALESCE(SUM(statut = "confirme"), 0) AS confirmes,
                    COALESCE(SUM(statut = "termine"), 0) AS termines,
                    COALESCE(SUM(statut = "expire"), 0) AS expires,
                    COALESCE(SUM(statut = "confirme" AND date_retrait < CURRENT_DATE), 0) AS retraits_en_retard,
                    COALESCE(SUM(CASE WHEN statut = "confirme" THEN quantite ELSE 0 END), 0) AS quantite_confirme,
                    COALESCE(SUM(CASE WHEN statut = "termine" THEN quantite ELSE 0 END), 0) AS quantite_terminee
                FROM don';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch();
    }

    public function associationsActives(): array
    {
        $associations = [];
        foreach ($this->donationNeeds() as $need) {
            $associations[] = [
                'id' => $need['association_id'],
                'nom' => $need['association_nom'],
                'ville' => $need['association_ville'],
                'produit_demande' => $need['produit'],
                'quantite_demandee_kg' => $need['quantite_restante_kg'],
                'capacite_kg' => $need['capacite_mensuelle_kg'],
            ];
        }

        return $associations;
    }
}
