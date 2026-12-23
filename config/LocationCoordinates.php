<?php

declare(strict_types=1);

final class LocationCoordinates
{
    public static function parse(mixed $latitude, mixed $longitude): array
    {
        if (($latitude !== null && !is_string($latitude) && !is_int($latitude) && !is_float($latitude))
            || ($longitude !== null && !is_string($longitude) && !is_int($longitude) && !is_float($longitude))) {
            return [
                'latitude' => null,
                'longitude' => null,
                'error' => 'Partagez une position GPS valide ou laissez les deux champs vides.',
            ];
        }

        $latitude = trim((string) ($latitude ?? ''));
        $longitude = trim((string) ($longitude ?? ''));

        if ($latitude === '' && $longitude === '') {
            return ['latitude' => null, 'longitude' => null, 'error' => null];
        }

        $latitudeValue = filter_var($latitude, FILTER_VALIDATE_FLOAT);
        $longitudeValue = filter_var($longitude, FILTER_VALIDATE_FLOAT);
        if ($latitudeValue === false || $longitudeValue === false
            || !is_finite((float) $latitudeValue)
            || !is_finite((float) $longitudeValue)
            || $latitudeValue < -90 || $latitudeValue > 90
            || $longitudeValue < -180 || $longitudeValue > 180) {
            return [
                'latitude' => null,
                'longitude' => null,
                'error' => 'Partagez une position GPS valide ou laissez les deux champs vides.',
            ];
        }

        return [
            'latitude' => (float) $latitudeValue,
            'longitude' => (float) $longitudeValue,
            'error' => null,
        ];
    }

    public static function distanceKm(
        mixed $latitude1,
        mixed $longitude1,
        mixed $latitude2,
        mixed $longitude2
    ): ?float {
        $first = self::parse($latitude1, $longitude1);
        $second = self::parse($latitude2, $longitude2);
        if ($first['error'] !== null || $second['error'] !== null
            || $first['latitude'] === null || $second['latitude'] === null) {
            return null;
        }

        $latitudeDelta = deg2rad($second['latitude'] - $first['latitude']);
        $longitudeDelta = deg2rad($second['longitude'] - $first['longitude']);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($first['latitude']))
            * cos(deg2rad($second['latitude']))
            * sin($longitudeDelta / 2) ** 2;

        return 6371.0088 * 2 * atan2(sqrt(min(1, $a)), sqrt(max(0, 1 - $a)));
    }
}
