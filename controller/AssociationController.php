<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/Association.php';
require_once __DIR__ . '/../config/ImageStorage.php';
require_once __DIR__ . '/../config/LocationCoordinates.php';

final class AssociationController
{
    public function __construct(private Association $association)
    {
    }

    public function index(?array $filters = null): array
    {
        return $this->association->all($filters);
    }

    public function find(int $id): ?array
    {
        return $this->association->find($id);
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->association->findForUser($id, $userId);
    }

    public function activeDirectory(): array
    {
        return $this->association->activeDirectory();
    }

    public function normalizeFilters(array $input): array
    {
        $status = (string) ($input['statut'] ?? '');
        $sort = (string) ($input['sort'] ?? 'created_desc');

        return [
            'q' => mb_substr(trim((string) ($input['q'] ?? '')), 0, 100),
            'statut' => in_array($status, ['en_attente', 'active', 'inactive'], true) ? $status : '',
            'date_from' => $this->validDate($input['date_from'] ?? ''),
            'date_to' => $this->validDate($input['date_to'] ?? ''),
            'sort' => in_array($sort, [
                'created_desc', 'created_asc', 'name_asc', 'name_desc',
                'status_asc', 'capacity_desc', 'need_desc',
            ], true) ? $sort : 'created_desc',
        ];
    }

    public function forUser(int $userId, array $filters): array
    {
        return $this->association->forUser($userId, $filters);
    }

    public function statistics(array $filters, ?int $userId = null): array
    {
        return $this->association->statistics($filters, $userId);
    }

    public function cancelForUser(int $id, int $userId): array
    {
        return ['success' => $this->association->cancelForUser($id, $userId)];
    }

    public function updateForUser(
        int $id,
        int $userId,
        array $input,
        ?array $imageUpload = null,
        bool $removeImage = false
    ): array
    {
        $current = $this->association->findForUser($id, $userId);
        if (!$current || !in_array($current['statut'], ['en_attente', 'active'], true)) {
            return ['success' => false, 'errors' => ['association' => 'Cette association ne peut plus etre modifiee.']];
        }

        $data = $this->normalizeData($input, $current);
        $errors = $this->validate($data, true);
        if ($data['email'] !== '' && $this->association->emailExists($data['email'], $id)) {
            $errors['email'] = 'Cette adresse email est deja utilisee.';
        }
        if (!$this->association->canSetCapacity($id, (float) $data['capacite_kg'])) {
            $errors['capacite_kg'] = 'La capacite ne peut pas etre inferieure aux dons confirmes ou deja remis ce mois-ci.';
        }
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $newImage = $this->saveAssociationImage($imageUpload, $errors);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $removeImage = $removeImage && $newImage === null;
        $data['image_path'] = $newImage ?? ($removeImage ? null : ($current['image_path'] ?? null));

        try {
            $updated = $this->association->updateForUser($id, $userId, $data);
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                ImageStorage::delete($newImage, 'associations');
            }
            throw $exception;
        }
        if (!$updated && $newImage !== null) {
            ImageStorage::delete($newImage, 'associations');
        }
        if ($updated && ($newImage !== null || $removeImage)) {
            ImageStorage::delete($current['image_path'] ?? null, 'associations');
        }

        return ['success' => $updated];
    }

    public function store(array $input, ?array $imageUpload = null): array
    {
        $data = $this->normalizeData($input);
        $errors = $this->validate($data, true);
        $coordinates = LocationCoordinates::parse($data['latitude'], $data['longitude']);
        $email = $data['email'];

        if ($email !== '' && $this->association->emailExists($email)) {
            $errors['email'] = 'Cette adresse email est deja utilisee.';
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $imageName = $this->saveAssociationImage($imageUpload, $errors);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        try {
            $id = $this->association->create([
                'nom' => $data['nom'],
                'domaine' => $data['domaine'],
                'ville' => $data['ville'],
                'telephone' => $data['telephone'],
                'email' => $email,
                'responsable' => $data['responsable'],
                'image_path' => $imageName,
                'produit_demande' => $data['produit_demande'],
                'quantite_demandee_kg' => $data['quantite_demandee_kg'],
                'capacite_kg' => $data['capacite_kg'],
                'objectif_mensuel_kg' => $data['objectif_mensuel_kg'],
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
                'statut' => 'en_attente',
                'id_user' => $input['id_user'] ?? null,
            ]);
        } catch (Throwable $exception) {
            if ($imageName !== null) {
                ImageStorage::delete($imageName, 'associations');
            }
            throw $exception;
        }

        return ['success' => true, 'id' => $id];
    }

    public function update(int $id, array $input, ?array $imageUpload = null, bool $removeImage = false): array
    {
        $current = $this->association->find($id);
        if (!$current) {
            return ['success' => false, 'errors' => ['association' => 'Association introuvable.']];
        }
        $data = $this->normalizeData($input, $current);
        $errors = $this->validate($data, false);
        $coordinates = LocationCoordinates::parse($data['latitude'], $data['longitude']);
        $email = $data['email'];

        if ($email !== '' && $this->association->emailExists($email, $id)) {
            $errors['email'] = 'Cette adresse email est deja utilisee.';
        }
        if (!$this->association->canSetCapacity($id, (float) $data['capacite_kg'])) {
            $errors['capacite_kg'] = 'La capacite ne peut pas etre inferieure aux dons en attente, confirmes ou deja remis ce mois-ci.';
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $newImage = $this->saveAssociationImage($imageUpload, $errors);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $removeImage = $removeImage && $newImage === null;
        $data['image_path'] = $newImage ?? ($removeImage ? null : ($current['image_path'] ?? null));

        try {
            $updated = $this->association->update($id, [
                'nom' => $data['nom'],
                'domaine' => $data['domaine'],
                'ville' => $data['ville'],
                'telephone' => $data['telephone'],
                'email' => $email,
                'responsable' => $data['responsable'],
                'image_path' => $data['image_path'],
                'produit_demande' => $data['produit_demande'],
                'quantite_demandee_kg' => $data['quantite_demandee_kg'],
                'capacite_kg' => $data['capacite_kg'],
                'objectif_mensuel_kg' => $data['objectif_mensuel_kg'],
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
                'statut' => in_array($input['statut'] ?? '', ['en_attente', 'active', 'inactive'], true)
                    ? $input['statut']
                    : 'active',
            ]);
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                ImageStorage::delete($newImage, 'associations');
            }
            throw $exception;
        }
        if (!$updated && $newImage !== null) {
            ImageStorage::delete($newImage, 'associations');
        }
        if ($updated && ($newImage !== null || $removeImage)) {
            ImageStorage::delete($current['image_path'] ?? null, 'associations');
        }

        return ['success' => $updated];
    }

    public function updateStatut(int $id, string $statut): array
    {
        return ['success' => $this->association->updateStatut($id, $statut)];
    }

    public function delete(int $id): array
    {
        try {
            $current = $this->association->find($id);
            $deleted = $this->association->delete($id);
            if ($deleted && $current) {
                ImageStorage::delete($current['image_path'] ?? null, 'associations');
            }
            return ['success' => $deleted];
        } catch (PDOException $exception) {
            return [
                'success' => false,
                'errors' => ['association' => 'Impossible de supprimer: des dons sont lies a cette association.'],
            ];
        }
    }

    private function normalizeData(array $input, array $defaults = []): array
    {
        $data = [];
        foreach ([
            'nom', 'domaine', 'ville', 'telephone', 'email', 'responsable',
            'produit_demande',
        ] as $field) {
            $data[$field] = trim((string) ($input[$field] ?? $defaults[$field] ?? ''));
        }
        $data['email'] = strtolower($data['email']);
        foreach (['quantite_demandee_kg', 'capacite_kg', 'objectif_mensuel_kg'] as $field) {
            $data[$field] = $input[$field] ?? $defaults[$field] ?? 0;
        }
        foreach (['latitude', 'longitude'] as $field) {
            $data[$field] = $input[$field] ?? $defaults[$field] ?? null;
        }

        return $data;
    }

    private function saveAssociationImage(?array $imageUpload, array &$errors): ?string
    {
        try {
            return ImageStorage::save($imageUpload, 'associations');
        } catch (InvalidArgumentException $exception) {
            $errors['image'] = $exception->getMessage();
            return null;
        }
    }

    private function validate(array $input, bool $requireNeed): array
    {
        $errors = [];
        $nom = trim((string) ($input['nom'] ?? ''));
        $domaine = trim((string) ($input['domaine'] ?? ''));
        $ville = trim((string) ($input['ville'] ?? ''));
        $telephone = trim((string) ($input['telephone'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $responsable = trim((string) ($input['responsable'] ?? ''));
        $product = trim((string) ($input['produit_demande'] ?? ''));
        $requested = filter_var($input['quantite_demandee_kg'] ?? 0, FILTER_VALIDATE_FLOAT);
        $capacity = filter_var($input['capacite_kg'] ?? 0, FILTER_VALIDATE_FLOAT);
        $goal = filter_var($input['objectif_mensuel_kg'] ?? 0, FILTER_VALIDATE_FLOAT);
        $coordinates = LocationCoordinates::parse(
            $input['latitude'] ?? null,
            $input['longitude'] ?? null
        );

        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 150) {
            $errors['nom'] = 'Le nom doit contenir entre 3 et 150 caracteres.';
        }
        if ($domaine === '') {
            $errors['domaine'] = 'Choisissez un domaine d activite.';
        }
        if ($ville === '') {
            $errors['ville'] = 'Choisissez une ville.';
        }
        if (!preg_match('/^\+?[0-9][0-9 .-]{7,29}$/', $telephone)) {
            $errors['telephone'] = 'Saisissez un numero de telephone valide.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors['email'] = 'Saisissez une adresse email valide.';
        }
        if (mb_strlen($responsable) < 3 || mb_strlen($responsable) > 150) {
            $errors['responsable'] = 'Le responsable doit contenir entre 3 et 150 caracteres.';
        }
        if (($requireNeed && (mb_strlen($product) < 2 || mb_strlen($product) > 100))
            || (!$requireNeed && $product !== '' && mb_strlen($product) > 100)) {
            $errors['produit_demande'] = 'Indiquez un produit demande valide (2 a 100 caracteres).';
        }
        if ($requested === false || $requested < 0 || $requested > 1000000
            || ($requireNeed && $requested <= 0)) {
            $errors['quantite_demandee_kg'] = 'La quantite demandee doit etre positive et inferieure a 1 000 000 kg.';
        }
        if ($capacity === false || $capacity < 0 || $capacity > 1000000) {
            $errors['capacite_kg'] = 'La capacite doit etre comprise entre 0 et 1 000 000 kg.';
        }
        if ($goal === false || $goal < 0 || $goal > 1000000) {
            $errors['objectif_mensuel_kg'] = 'L objectif mensuel doit etre compris entre 0 et 1 000 000 kg.';
        }
        if ($coordinates['error'] !== null) {
            $errors['location'] = $coordinates['error'];
        }

        return $errors;
    }

    private function validDate(mixed $value): string
    {
        $date = trim((string) $value);
        if ($date === '') {
            return '';
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : '';
    }
}
