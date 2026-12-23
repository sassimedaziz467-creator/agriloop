<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/Utilisateur.php';
require_once __DIR__ . '/../config/ProfileFileStorage.php';

final class UtilisateurController
{
    public function __construct(private Utilisateur $utilisateur)
    {
    }

    public function register(array $input): array
    {
        $errors = [];
        $nom = trim((string) ($input['nom'] ?? ''));
        $prenom = trim((string) ($input['prenom'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $telephone = trim((string) ($input['telephone'] ?? ''));
        $ville = trim((string) ($input['ville'] ?? ''));
        $password = (string) ($input['mot_de_passe'] ?? '');
        $passwordConfirm = (string) ($input['mot_de_passe_confirmation'] ?? '');
        $role = (string) ($input['role'] ?? '');

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caracteres.';
        }
        if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
            $errors['prenom'] = 'Le prenom doit contenir entre 2 et 100 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors['email'] = 'Saisissez une adresse email valide.';
        } elseif (strtolower($email) === 'admin.agriloop@agriloop.tn') {
            $errors['email'] = 'Cet email est reserve au compte administrateur.';
        } elseif ($this->utilisateur->emailExists($email)) {
            $errors['email'] = 'Cette adresse email est deja utilisee.';
        }
        if (!preg_match('/^\+?[0-9][0-9 .-]{7,29}$/', $telephone)) {
            $errors['telephone'] = 'Saisissez un numero de telephone valide.';
        }
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
            $errors['ville'] = 'Saisissez une ville valide.';
        }
        if (!in_array($role, ['agriculteur', 'acheteur'], true)) {
            $errors['role'] = 'Choisissez un role valide.';
        }
        if (mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caracteres.';
        } elseif ($password !== $passwordConfirm) {
            $errors['mot_de_passe_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $id = $this->utilisateur->create([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => $password,
            'telephone' => $telephone,
            'ville' => $ville,
            'role' => $role,
        ]);

        return ['success' => true, 'id' => $id];
    }

    public function login(string $email, string $password): array
    {
        $user = $this->utilisateur->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['mot_de_passe'])) {
            return [
                'success' => false,
                'errors' => ['identifiants' => 'Email ou mot de passe incorrect.'],
            ];
        }
        if ((int) ($user['actif'] ?? 1) !== 1) {
            return [
                'success' => false,
                'errors' => ['identifiants' => 'Ce compte est desactive. Contactez l administrateur.'],
            ];
        }

        return ['success' => true, 'user' => $user];
    }

    public function all(): array
    {
        return $this->utilisateur->findAll();
    }

    public function ecoRanking(): array
    {
        $ranking = $this->utilisateur->ecoRanking();
        foreach ($ranking as $index => $farmer) {
            $ranking[$index]['rang'] = $index + 1;
        }

        return $ranking;
    }

    public function find(int $id): ?array
    {
        return $id > 0 ? $this->utilisateur->findById($id) : null;
    }

    public function delete(int $id, int $currentUserId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Utilisateur introuvable.']];
        }
        if ($id === $currentUserId) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Vous ne pouvez pas supprimer votre propre compte.']];
        }

        $user = $this->utilisateur->findById($id);
        if (!$user) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Utilisateur introuvable.']];
        }
        if ($user['role'] === 'administrateur'
            && (int) ($user['actif'] ?? 0) === 1
            && $this->utilisateur->countAdministrateurs() <= 1) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Le dernier administrateur ne peut pas etre supprime.']];
        }

        try {
            $deleted = $this->utilisateur->delete($id);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000'
                || (int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }
            return [
                'success' => false,
                'errors' => ['utilisateur' => 'Utilisateur lie a des dons. Supprimez ou reassignez ces donnees avant cet utilisateur.'],
            ];
        }

        if ($deleted) {
            ProfileFileStorage::delete($user['profile_file_path'] ?? null);
        }

        return $deleted
            ? ['success' => true]
            : ['success' => false, 'errors' => ['utilisateur' => 'Suppression impossible.']];
    }

    public function updateProfile(
        int $id,
        array $input,
        ?array $profileUpload = null,
        bool $removeProfileFile = false
    ): array
    {
        $user = $this->utilisateur->findById($id);
        if (!$user) {
            return ['success' => false, 'errors' => ['profil' => 'Utilisateur introuvable.']];
        }

        $nom = trim((string) ($input['nom'] ?? ''));
        $prenom = trim((string) ($input['prenom'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $telephone = trim((string) ($input['telephone'] ?? ''));
        $ville = trim((string) ($input['ville'] ?? ''));
        $password = (string) ($input['mot_de_passe'] ?? '');
        $passwordConfirmation = (string) ($input['mot_de_passe_confirmation'] ?? '');
        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caracteres.';
        }
        if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
            $errors['prenom'] = 'Le prenom doit contenir entre 2 et 100 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors['email'] = 'Saisissez une adresse email valide.';
        } elseif ($this->utilisateur->emailExistsExcept($id, $email)) {
            $errors['email'] = 'Cette adresse email est deja utilisee.';
        }
        if (!preg_match('/^\+?[0-9][0-9 .-]{7,29}$/', $telephone)) {
            $errors['telephone'] = 'Saisissez un numero de telephone valide.';
        }
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
            $errors['ville'] = 'Saisissez une ville valide.';
        }
        if ($password !== '' && mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caracteres.';
        } elseif ($password !== $passwordConfirmation) {
            $errors['mot_de_passe_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        try {
            $newProfileFile = ProfileFileStorage::save($profileUpload);
        } catch (InvalidArgumentException $exception) {
            return ['success' => false, 'errors' => ['profile_file' => $exception->getMessage()]];
        }

        $removeProfileFile = $removeProfileFile && $newProfileFile === null;
        $profileFilePath = $newProfileFile
            ?? ($removeProfileFile ? null : ($user['profile_file_path'] ?? null));
        try {
            $updated = $this->utilisateur->updateProfile($id, [
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'ville' => $ville,
                'mot_de_passe' => $password,
                'profile_file_path' => $profileFilePath,
            ]);
        } catch (Throwable $exception) {
            if ($newProfileFile !== null) {
                ProfileFileStorage::delete($newProfileFile);
            }
            throw $exception;
        }
        if (!$updated && $newProfileFile !== null) {
            ProfileFileStorage::delete($newProfileFile);
        }
        if ($updated && ($newProfileFile !== null || $removeProfileFile)) {
            ProfileFileStorage::delete($user['profile_file_path'] ?? null);
        }

        return $updated
            ? ['success' => true]
            : ['success' => false, 'errors' => ['profil' => 'Modification impossible.']];
    }

    public function deactivateByAdmin(int $id, int $currentUserId): array
    {
        if ($id === $currentUserId) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Vous ne pouvez pas desactiver votre propre compte.']];
        }
        $user = $this->utilisateur->findById($id);
        if (!$user) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Utilisateur introuvable.']];
        }
        if ($user['role'] === 'administrateur'
            && $this->utilisateur->countAdministrateurs() <= 1) {
            return ['success' => false, 'errors' => ['utilisateur' => 'Le dernier administrateur ne peut pas etre desactive.']];
        }
        $updated = $this->utilisateur->deactivate($id);
        return $updated
            ? ['success' => true]
            : ['success' => false, 'errors' => ['utilisateur' => 'Modification impossible.']];
    }

    public function deactivateSelf(int $id, string $role): array
    {
        if ($id <= 0 || !in_array($role, ['agriculteur', 'acheteur'], true)) {
            return ['success' => false, 'errors' => ['profil' => 'La desactivation est reservee aux comptes agriculteur et acheteur.']];
        }

        $user = $this->utilisateur->findById($id);
        if (!$user || $user['role'] !== $role || (int) ($user['actif'] ?? 0) !== 1) {
            return ['success' => false, 'errors' => ['profil' => 'Le compte ne peut pas etre desactive.']];
        }

        return $this->utilisateur->deactivate($id)
            ? ['success' => true]
            : ['success' => false, 'errors' => ['profil' => 'Desactivation impossible.']];
    }
}
