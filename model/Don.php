<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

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
                (quantite, date_retrait, remarque, statut, id_association, id_user)
                VALUES
                (:quantite, :date_retrait, :remarque, :statut, :id_association, :id_user)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'quantite' => $data['quantite'],
            'date_retrait' => $data['date_retrait'],
            'remarque' => $data['remarque'],
            'statut' => $data['statut'] ?? 'en_attente',
            'id_association' => $data['id_association'],
            'id_user' => $data['id_user'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function allWithJointure(?string $statut = null): array
    {
        $sql = 'SELECT d.*,
                       a.nom AS association_nom,
                       a.responsable AS association_responsable
                FROM don d
                INNER JOIN association a ON a.id = d.id_association';

        $params = [];
        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE d.statut = :statut';
            $params['statut'] = $statut;
        }

        $sql .= ' ORDER BY d.created_at DESC, d.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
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

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE don SET
                    quantite = :quantite,
                    date_retrait = :date_retrait,
                    remarque = :remarque,
                    id_association = :id_association
                WHERE id = :id AND statut IN ("en_attente", "confirme")';
        $stmt = $this->pdo->prepare($sql);
        $executed = $stmt->execute([
            'id' => $id,
            'quantite' => $data['quantite'],
            'date_retrait' => $data['date_retrait'],
            'remarque' => $data['remarque'],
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

    public function stats(): array
    {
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

        return $this->pdo->query($sql)->fetch();
    }

    public function associationsActives(): array
    {
        return $this->pdo->query(
            'SELECT id, nom FROM association WHERE statut = "active" ORDER BY nom'
        )->fetchAll();
    }
}
