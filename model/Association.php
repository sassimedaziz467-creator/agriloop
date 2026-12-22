<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

final class Association
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnexion();
    }

    public static function createWithDatabase(): self
    {
        return new self(Database::getConnexion());
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO association
                (nom, domaine, ville, telephone, email, responsable, image_path, produit_demande,
                 quantite_demandee_kg, capacite_kg, objectif_mensuel_kg,
                 latitude, longitude, statut, id_user)
                VALUES (:nom, :domaine, :ville, :telephone, :email, :responsable, :image_path, :produit_demande,
                 :quantite_demandee_kg, :capacite_kg, :objectif_mensuel_kg,
                 :latitude, :longitude, :statut, :id_user)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'nom' => $data['nom'],
            'domaine' => $data['domaine'],
            'ville' => $data['ville'],
            'telephone' => $data['telephone'],
            'email' => $data['email'],
            'responsable' => $data['responsable'],
            'image_path' => $data['image_path'] ?? null,
            'produit_demande' => $data['produit_demande'] ?? '',
            'quantite_demandee_kg' => $data['quantite_demandee_kg'] ?? 0,
            'capacite_kg' => $data['capacite_kg'] ?? 0,
            'objectif_mensuel_kg' => $data['objectif_mensuel_kg'] ?? 0,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'statut' => $data['statut'] ?? 'en_attente',
            'id_user' => $data['id_user'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function all(?array $filters = null): array
    {
        $filters ??= ['q' => '', 'statut' => '', 'date_from' => '', 'date_to' => '', 'sort' => 'created_desc'];
        [$where, $params] = $this->adminFilterSql($filters);
        $stmt = $this->pdo->prepare(
            'SELECT a.*, a.produit_demande AS produits_demandes,
                    a.quantite_demandee_kg AS besoin_total_kg
             FROM association a ' . $where . '
             ORDER BY ' . $this->userSort($filters['sort'] ?? 'created_desc')
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function activeDirectory(): array
    {
        return $this->pdo->query(
            'SELECT a.id, a.nom, a.domaine, a.ville, a.image_path, a.produit_demande,
                    a.quantite_demandee_kg, a.capacite_kg, a.objectif_mensuel_kg,
                    a.latitude, a.longitude,
                    COALESCE(SUM(CASE
                        WHEN d.statut = "termine"
                         AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                         AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")
                        THEN d.quantite ELSE 0 END), 0) AS objectif_mensuel_recu_kg,
                    COALESCE(SUM(CASE
                        WHEN d.statut = "termine"
                         AND LOWER(d.produit) = LOWER(a.produit_demande)
                        THEN d.quantite ELSE 0 END), 0) AS quantite_recue_kg,
                    COALESCE(SUM(CASE
                        WHEN d.statut IN ("confirme", "termine")
                         AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                         AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")
                        THEN d.quantite ELSE 0 END), 0) AS capacite_mensuelle_utilisee_kg
             FROM association a
             LEFT JOIN don d ON d.id_association = a.id
             WHERE a.statut = "active"
             GROUP BY a.id
             ORDER BY a.ville, a.nom'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM association WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE association SET
                    nom = :nom,
                    domaine = :domaine,
                    ville = :ville,
                    telephone = :telephone,
                    email = :email,
                    responsable = :responsable,
                    image_path = :image_path,
                    produit_demande = :produit_demande,
                    quantite_demandee_kg = :quantite_demandee_kg,
                    capacite_kg = :capacite_kg,
                    objectif_mensuel_kg = :objectif_mensuel_kg,
                    latitude = :latitude,
                    longitude = :longitude,
                    statut = :statut
                WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'nom' => $data['nom'],
            'domaine' => $data['domaine'],
            'ville' => $data['ville'],
            'telephone' => $data['telephone'],
            'email' => $data['email'],
            'responsable' => $data['responsable'],
            'image_path' => $data['image_path'] ?? null,
            'produit_demande' => $data['produit_demande'] ?? '',
            'quantite_demandee_kg' => $data['quantite_demandee_kg'] ?? 0,
            'capacite_kg' => $data['capacite_kg'] ?? 0,
            'objectif_mensuel_kg' => $data['objectif_mensuel_kg'] ?? 0,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'statut' => $data['statut'],
        ]);
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM association WHERE id = :id AND id_user = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $association = $stmt->fetch();

        return $association ?: null;
    }

    public function forUser(int $userId, array $filters): array
    {
        [$where, $params] = $this->userFilterSql($userId, $filters);
        $sql = 'SELECT a.*,
                    a.quantite_demandee_kg AS besoin_total_kg,
                    a.produit_demande AS produits_demandes,
                    COALESCE(SUM(CASE
                        WHEN d.statut = "termine"
                         AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                         AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")
                        THEN d.quantite ELSE 0 END), 0) AS objectif_mensuel_recu_kg,
                    COALESCE(SUM(CASE
                        WHEN d.statut = "termine"
                         AND LOWER(d.produit) = LOWER(a.produit_demande)
                        THEN d.quantite ELSE 0 END), 0) AS quantite_recue_kg,
                    COALESCE(SUM(CASE
                        WHEN d.statut = "confirme"
                         AND LOWER(d.produit) = LOWER(a.produit_demande)
                        THEN d.quantite ELSE 0 END), 0) AS quantite_reservee_kg,
                    COALESCE(SUM(CASE
                        WHEN d.statut IN ("confirme", "termine")
                         AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                         AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")
                        THEN d.quantite ELSE 0 END), 0) AS capacite_mensuelle_utilisee_kg,
                    COALESCE(SUM(CASE
                        WHEN LOWER(d.produit) = LOWER(a.produit_demande)
                         AND d.statut IN ("en_attente", "confirme", "termine")
                        THEN d.quantite ELSE 0 END), 0) AS besoin_reserve_kg
                FROM association a
                LEFT JOIN don d ON d.id_association = a.id
                ' . $where . '
                GROUP BY a.id
                ORDER BY ' . $this->userSort($filters['sort'] ?? 'created_desc');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function statistics(array $filters, ?int $userId = null): array
    {
        if ($userId === null) {
            [$where, $params] = $this->adminFilterSql($filters);
        } else {
            [$where, $params] = $this->userFilterSql($userId, $filters);
        }
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total,
                COALESCE(SUM(a.statut = "active"), 0) AS actives,
                COALESCE(SUM(a.statut = "en_attente"), 0) AS en_attente,
                COALESCE(SUM(a.statut = "inactive"), 0) AS inactives,
                COALESCE(SUM(a.objectif_mensuel_kg), 0) AS objectif_total_kg,
                COALESCE(SUM(a.quantite_demandee_kg), 0) AS besoin_total_kg,
                COALESCE(SUM(a.capacite_kg), 0) AS capacite_totale_kg
             FROM association a ' . $where
        );
        $stmt->execute($params);

        return $stmt->fetch();
    }

    public function updateForUser(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE association
             SET nom = :nom, domaine = :domaine, ville = :ville,
                 telephone = :telephone, email = :email, responsable = :responsable,
                 image_path = :image_path,
                 produit_demande = :produit_demande,
                 quantite_demandee_kg = :quantite_demandee_kg,
                 capacite_kg = :capacite_kg,
                 objectif_mensuel_kg = :objectif_mensuel_kg,
                 latitude = :latitude,
                 longitude = :longitude
             WHERE id = :id AND id_user = :user_id AND statut IN ("en_attente", "active")'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'nom' => $data['nom'],
            'domaine' => $data['domaine'],
            'ville' => $data['ville'],
            'telephone' => $data['telephone'],
            'email' => $data['email'],
            'responsable' => $data['responsable'],
            'image_path' => $data['image_path'] ?? null,
            'produit_demande' => $data['produit_demande'],
            'quantite_demandee_kg' => $data['quantite_demandee_kg'],
            'capacite_kg' => $data['capacite_kg'],
            'objectif_mensuel_kg' => $data['objectif_mensuel_kg'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ]);

        if ($stmt->rowCount() === 1) {
            return true;
        }
        $current = $this->findForUser($id, $userId);

        return $current !== null && in_array($current['statut'], ['en_attente', 'active'], true);
    }

    public function cancelForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE association SET statut = "inactive"
             WHERE id = :id AND id_user = :user_id AND statut IN ("en_attente", "active")'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return $stmt->rowCount() === 1;
    }

    public function canSetCapacity(int $id, float $capacity): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(d.quantite), 0)
             FROM don d
             WHERE d.id_association = :id
               AND d.statut IN ("en_attente", "confirme", "termine")
               AND d.date_retrait >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
               AND d.date_retrait < DATE_FORMAT(CURRENT_DATE + INTERVAL 1 MONTH, "%Y-%m-01")'
        );
        $stmt->execute(['id' => $id]);

        return $capacity >= (float) $stmt->fetchColumn();
    }

    private function userFilterSql(int $userId, array $filters): array
    {
        $conditions = ['a.id_user = :user_id'];
        $params = ['user_id' => $userId];

        if ($filters['statut'] !== '') {
            $conditions[] = 'a.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'a.created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'a.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $params['date_to'] = $filters['date_to'];
        }
        if ($filters['q'] !== '') {
            $conditions[] = '(a.nom LIKE :search_name OR a.ville LIKE :search_city
                OR a.produit_demande LIKE :search_product OR a.domaine LIKE :search_domain)';
            $params['search_name'] = '%' . $filters['q'] . '%';
            $params['search_city'] = '%' . $filters['q'] . '%';
            $params['search_product'] = '%' . $filters['q'] . '%';
            $params['search_domain'] = '%' . $filters['q'] . '%';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    private function adminFilterSql(array $filters): array
    {
        $conditions = [];
        $params = [];
        if (($filters['statut'] ?? '') !== '') {
            $conditions[] = 'a.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conditions[] = 'a.created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conditions[] = 'a.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $params['date_to'] = $filters['date_to'];
        }
        if (($filters['q'] ?? '') !== '') {
            $conditions[] = '(a.nom LIKE :search_name OR a.ville LIKE :search_city
                OR a.produit_demande LIKE :search_product OR a.domaine LIKE :search_domain)';
            foreach (['search_name', 'search_city', 'search_product', 'search_domain'] as $key) {
                $params[$key] = '%' . $filters['q'] . '%';
            }
        }

        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    private function userSort(string $sort): string
    {
        return [
            'created_desc' => 'a.created_at DESC, a.id DESC',
            'created_asc' => 'a.created_at ASC, a.id ASC',
            'name_asc' => 'a.nom ASC, a.id ASC',
            'name_desc' => 'a.nom DESC, a.id DESC',
            'status_asc' => 'a.statut ASC, a.nom ASC',
            'capacity_desc' => 'a.capacite_kg DESC, a.nom ASC',
            'need_desc' => 'a.quantite_demandee_kg DESC, a.nom ASC',
        ][$sort] ?? 'a.created_at DESC, a.id DESC';
    }

    public function updateStatut(int $id, string $statut): bool
    {
        if (!in_array($statut, ['en_attente', 'active', 'inactive'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE association SET statut = :statut WHERE id = :id'
        );
        return $stmt->execute(['id' => $id, 'statut' => $statut]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM association WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM association WHERE email = :email');
            $stmt->execute(['email' => $email]);
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM association WHERE email = :email AND id <> :id'
            );
            $stmt->execute(['email' => $email, 'id' => $exceptId]);
        }

        return (bool) $stmt->fetchColumn();
    }
}
