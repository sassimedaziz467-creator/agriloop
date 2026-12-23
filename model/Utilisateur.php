<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

final class Utilisateur
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function createWithDatabase(): self
    {
        return new self(Database::getConnexion());
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM utilisateur WHERE email = :email'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM utilisateur WHERE email = :email');
        $stmt->execute(['email' => strtolower(trim($email))]);
        return (bool) $stmt->fetchColumn();
    }

    public function issuePasswordReset(string $email, string $tokenHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE utilisateur
             SET password_reset_token_hash = :token_hash,
                 password_reset_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR),
                 password_reset_requested_at = UTC_TIMESTAMP()
             WHERE email = :email
               AND actif = 1
               AND (
                   password_reset_requested_at IS NULL
                   OR password_reset_requested_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE)
               )'
        );
        $stmt->execute([
            'token_hash' => $tokenHash,
            'email' => strtolower(trim($email)),
        ]);

        return $stmt->rowCount() === 1;
    }

    public function clearPasswordReset(string $tokenHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE utilisateur
             SET password_reset_token_hash = NULL,
                 password_reset_expires_at = NULL,
                 password_reset_requested_at = NULL
             WHERE password_reset_token_hash = :token_hash'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
    }

    public function isPasswordResetValid(string $tokenHash): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM utilisateur
             WHERE password_reset_token_hash = :token_hash
               AND password_reset_expires_at > UTC_TIMESTAMP()
               AND actif = 1
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => $tokenHash]);

        return (bool) $stmt->fetchColumn();
    }

    public function consumePasswordReset(string $tokenHash, string $password): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE utilisateur
             SET mot_de_passe = :mot_de_passe,
                 password_reset_token_hash = NULL,
                 password_reset_expires_at = NULL,
                 password_reset_requested_at = NULL
             WHERE password_reset_token_hash = :token_hash
               AND password_reset_expires_at > UTC_TIMESTAMP()
               AND actif = 1'
        );
        $stmt->execute([
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'token_hash' => $tokenHash,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function resetPasswordByEmail(string $email, string $password): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE utilisateur
             SET mot_de_passe = :mot_de_passe,
                 password_reset_token_hash = NULL,
                 password_reset_expires_at = NULL,
                 password_reset_requested_at = NULL
             WHERE email = :email'
        );
        $stmt->execute([
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'email' => strtolower(trim($email)),
        ]);

        return $stmt->rowCount() === 1;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO utilisateur
             (nom, prenom, email, mot_de_passe, telephone, ville, role)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :telephone, :ville, :role)'
        );
        $stmt->execute([
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => strtolower(trim($data['email'])),
            'mot_de_passe' => password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
            'telephone' => $data['telephone'],
            'ville' => $data['ville'],
            'role' => $data['role'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, nom, prenom, email, telephone, ville, role, actif, created_at, updated_at
             FROM utilisateur
             ORDER BY id ASC'
        );
        return $stmt->fetchAll();
    }

    public function ecoRanking(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.nom, u.prenom,
                    SUM(CASE
                        WHEN d.statut IN ("confirme", "termine") THEN d.quantite
                        ELSE 0
                    END) AS eco_points,
                    SUM(CASE
                        WHEN d.statut IN ("confirme", "termine") THEN 1
                        ELSE 0
                    END) AS dons_confirmes,
                    SUM(CASE WHEN d.statut = "annule" THEN 1 ELSE 0 END) AS dons_annules,
                    ROUND(
                        100 * SUM(CASE
                            WHEN d.statut IN ("confirme", "termine") THEN 1
                            ELSE 0
                        END) / COUNT(*),
                        1
                    ) AS reputation
             FROM utilisateur u
             INNER JOIN don d ON d.id_user = u.id
             WHERE u.role = "agriculteur"
               AND u.actif = 1
               AND d.statut IN ("confirme", "termine", "annule")
             GROUP BY u.id, u.nom, u.prenom
             ORDER BY eco_points DESC, reputation DESC, u.prenom ASC, u.nom ASC, u.id ASC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nom, prenom, email, telephone, ville, profile_file_path, role, actif, created_at, updated_at
             FROM utilisateur
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function emailExistsExcept(int $id, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM utilisateur
             WHERE email = :email AND id <> :id
             LIMIT 1'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'id' => $id,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM utilisateur WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function countAdministrateurs(): int
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM utilisateur WHERE role = 'administrateur' AND actif = 1"
        );
        return (int) $stmt->fetchColumn();
    }

    public function deactivate(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE utilisateur SET actif = 0 WHERE id = :id'
        );
        return $stmt->execute(['id' => $id]);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $sql = 'UPDATE utilisateur
                SET nom = :nom,
                    prenom = :prenom,
                    email = :email,
                    telephone = :telephone,
                    ville = :ville,
                    profile_file_path = :profile_file_path';
        $params = [
            'id' => $id,
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => strtolower(trim($data['email'])),
            'telephone' => $data['telephone'],
            'ville' => $data['ville'],
            'profile_file_path' => $data['profile_file_path'],
        ];

        if (!empty($data['mot_de_passe'])) {
            $sql .= ', mot_de_passe = :mot_de_passe,
                     password_reset_token_hash = NULL,
                     password_reset_expires_at = NULL,
                     password_reset_requested_at = NULL';
            $params['mot_de_passe'] = password_hash((string) $data['mot_de_passe'], PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

}
