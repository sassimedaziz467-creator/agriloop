<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/Don.php';
require_once __DIR__ . '/../config/LocationCoordinates.php';

final class DonController
{
    public function __construct(private Don $don)
    {
    }

    public function index(string|array|null $filters = null): array
    {
        return $this->don->allWithJointure($filters);
    }

    public function stats(?array $filters = null): array
    {
        return $this->don->stats($filters);
    }

    public function find(int $id): ?array
    {
        return $this->don->find($id);
    }

    public function associationsActives(): array
    {
        return $this->don->associationsActives();
    }

    public function expirePending(): int
    {
        return $this->don->expirePending();
    }

    public function normalizeFilters(array $input): array
    {
        $status = (string) ($input['statut'] ?? '');
        $sort = (string) ($input['sort'] ?? 'created_desc');

        return [
            'q' => mb_substr(trim((string) ($input['q'] ?? '')), 0, 100),
            'statut' => in_array($status, ['en_attente', 'confirme', 'annule', 'expire', 'termine'], true)
                ? $status
                : '',
            'date_from' => $this->validDate($input['date_from'] ?? ''),
            'date_to' => $this->validDate($input['date_to'] ?? ''),
            'sort' => in_array($sort, [
                'created_desc', 'created_asc', 'date_asc', 'date_desc',
                'quantity_asc', 'quantity_desc', 'product_asc', 'status_asc',
            ], true) ? $sort : 'created_desc',
        ];
    }

    public function farmerOverview(int $userId, array $filters): array
    {
        $history = $this->don->farmerHistory($userId, $filters);
        $stats = [
            'total' => count($history),
            'quantite_totale' => 0.0,
            'confirmes' => 0,
            'quantite_confirme' => 0.0,
            'en_attente' => 0,
            'annules' => 0,
            'expires' => 0,
            'termines' => 0,
        ];
        foreach ($history as $donation) {
            $quantity = (float) $donation['quantite'];
            $stats['quantite_totale'] += $quantity;
            if ($donation['statut'] === 'confirme') {
                $stats['confirmes']++;
                $stats['quantite_confirme'] += $quantity;
            } elseif ($donation['statut'] === 'en_attente') {
                $stats['en_attente']++;
            } elseif ($donation['statut'] === 'annule') {
                $stats['annules']++;
            } elseif ($donation['statut'] === 'expire') {
                $stats['expires']++;
            } elseif ($donation['statut'] === 'termine') {
                $stats['termines']++;
            }
        }

        return ['history' => $history, 'stats' => $stats];
    }

    public function donorLeaderboard(): array
    {
        return $this->don->donorLeaderboard();
    }

    public function offersForBuyer(int $buyerId): array
    {
        return $this->don->offersForBuyer($buyerId);
    }

    public function rateDonor(int $buyerId, array $input): array
    {
        $donationId = filter_var($input['id_don'] ?? null, FILTER_VALIDATE_INT);
        $rating = filter_var($input['note'] ?? null, FILTER_VALIDATE_INT);
        if ($donationId === false || $donationId <= 0 || $rating === false || $rating < 1 || $rating > 5) {
            return ['success' => false, 'errors' => ['rating' => 'Choisissez une note entre 1 et 5.']];
        }

        if (!$this->don->rateDonor($donationId, $buyerId, $rating)) {
            return [
                'success' => false,
                'errors' => ['rating' => 'Seule l association proprietaire peut noter un don dont le retrait est termine.'],
            ];
        }

        return ['success' => true];
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->don->findForUser($id, $userId);
    }

    public function cancelForUser(int $id, int $userId): array
    {
        $success = $this->don->cancelForUser($id, $userId);

        return $success
            ? ['success' => true]
            : ['success' => false, 'errors' => ['don' => 'Seuls vos dons en attente peuvent etre annules.']];
    }

    public function produitsDemandesParAssociation(): array
    {
        return $this->don->productsDemandesParAssociation();
    }

    public function donationNeeds(): array
    {
        return $this->don->donationNeeds();
    }

    public function donationFormData(): array
    {
        $needs = $this->donationNeeds();
        $productsByAssociation = [];

        foreach ($needs as $need) {
            $associationId = (string) $need['association_id'];
            $productsByAssociation[$associationId] ??= [];
            $productsByAssociation[$associationId][] = (string) $need['produit'];
        }

        return [
            'needs' => $needs,
            'productsByAssociation' => $productsByAssociation,
        ];
    }

    public function updateForUser(int $id, int $userId, array $input): array
    {
        $current = $this->don->findForUser($id, $userId);
        if (!$current || $current['statut'] !== 'en_attente') {
            return ['success' => false, 'errors' => ['don' => 'Seuls vos dons en attente peuvent etre modifies.']];
        }
        $errors = $this->validate($input);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $quantity = (float) $input['quantite'];
        $associationId = (int) $input['id_association'];
        $product = trim((string) $input['produit']);
        $coordinates = LocationCoordinates::parse(
            $input['latitude'] ?? null,
            $input['longitude'] ?? null
        );
        if (!$this->don->canOfferToAssociation(
            $associationId,
            $product,
            $quantity,
            (string) $input['date_retrait'],
            $id
        )) {
            return [
                'success' => false,
                'errors' => ['id_association' => 'Le produit ne correspond pas au besoin ou la capacite restante est insuffisante.'],
            ];
        }

        return [
            'success' => $this->don->updateForUser($id, $userId, [
                'id_association' => $associationId,
                'produit' => $product,
                'quantite' => $quantity,
                'date_retrait' => (string) $input['date_retrait'],
                'date_consommation' => (string) $input['date_consommation'],
                'remarque' => trim((string) ($input['remarque'] ?? '')),
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
            ]),
        ];
    }

    public function store(array $input): array
    {
        $errors = $this->validate($input);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $coordinates = LocationCoordinates::parse(
            $input['latitude'] ?? null,
            $input['longitude'] ?? null
        );
        if (!$this->don->canOfferToAssociation(
            (int) $input['id_association'],
            trim((string) $input['produit']),
            (float) $input['quantite'],
            (string) $input['date_retrait']
        )) {
            return [
                'success' => false,
                'errors' => ['id_association' => 'Le produit ne correspond pas au besoin ou la capacite restante est insuffisante.'],
            ];
        }

        $id = $this->don->create([
            'quantite' => (float) $input['quantite'],
            'produit' => trim((string) $input['produit']),
            'date_retrait' => $input['date_retrait'],
            'date_consommation' => $input['date_consommation'],
            'remarque' => trim((string) ($input['remarque'] ?? '')),
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
            'statut' => 'en_attente',
            'id_association' => (int) $input['id_association'],
            'id_user' => (int) $input['id_user'],
        ]);

        return ['success' => true, 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $current = $this->don->find($id);
        if ($current === null || !in_array($current['statut'], ['en_attente', 'confirme'], true)) {
            return [
                'success' => false,
                'errors' => ['don' => 'Seuls les dons en attente ou confirmes peuvent etre modifies.'],
            ];
        }

        $errors = $this->validate($input);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $coordinates = LocationCoordinates::parse(
            $input['latitude'] ?? null,
            $input['longitude'] ?? null
        );

        $updated = $this->don->update($id, [
            'produit' => trim((string) ($input['produit'] ?? '')),
            'quantite' => (float) $input['quantite'],
            'date_retrait' => $input['date_retrait'],
            'date_consommation' => (string) ($input['date_consommation'] ?? ''),
            'remarque' => trim((string) ($input['remarque'] ?? '')),
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
            'id_association' => (int) $input['id_association'],
        ]);

        return $updated
            ? ['success' => true]
            : [
                'success' => false,
                'errors' => ['don' => 'Le don a change de statut et ne peut plus etre modifie.'],
            ];
    }

    public function updateStatut(int $id, string $statut): array
    {
        return ['success' => $this->don->updateStatut($id, $statut)];
    }

    public function delete(int $id): array
    {
        return ['success' => $this->don->delete($id)];
    }

    private function validate(array $input): array
    {
        $errors = [];
        $quantite = filter_var($input['quantite'] ?? null, FILTER_VALIDATE_FLOAT);
        $date = (string) ($input['date_retrait'] ?? '');
        $consumptionDate = (string) ($input['date_consommation'] ?? '');
        $product = trim((string) ($input['produit'] ?? ''));
        $associationId = filter_var($input['id_association'] ?? null, FILTER_VALIDATE_INT);

        if ($quantite === false || $quantite <= 0 || $quantite > 1000000) {
            $errors['quantite'] = 'La quantite doit etre un nombre positif inferieur ou egal a 1 000 000.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors['date_retrait'] = 'Saisissez une date valide.';
        } else {
            [$year, $month, $day] = array_map('intval', explode('-', $date));
            if (!checkdate($month, $day, $year)) {
                $errors['date_retrait'] = 'Saisissez une date valide.';
            } elseif ($date < date('Y-m-d')) {
                $errors['date_retrait'] = 'La date de retrait ne peut pas etre dans le passe.';
            }
        }
        if (mb_strlen($product) < 2 || mb_strlen($product) > 100) {
            $errors['produit'] = 'Choisissez un produit demande valide.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $consumptionDate)) {
            $errors['date_consommation'] = 'Saisissez une date de consommation valide.';
        } else {
            [$year, $month, $day] = array_map('intval', explode('-', $consumptionDate));
            if (!checkdate($month, $day, $year) || $consumptionDate < $date) {
                $errors['date_consommation'] = 'La date de consommation doit etre au moins egale a la date de retrait.';
            }
        }
        if ($associationId === false || $associationId <= 0) {
            $errors['id_association'] = 'Choisissez une association.';
        }
        if (mb_strlen((string) ($input['remarque'] ?? '')) > 1000) {
            $errors['remarque'] = 'La remarque ne doit pas depasser 1000 caracteres.';
        }
        $coordinates = LocationCoordinates::parse(
            $input['latitude'] ?? null,
            $input['longitude'] ?? null
        );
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
