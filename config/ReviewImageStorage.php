<?php

declare(strict_types=1);

require_once __DIR__ . '/ImageStorage.php';

final class ReviewImageStorage
{
    public static function save(?array $upload): ?string
    {
        return ImageStorage::save($upload, 'avis');
    }

    public static function delete(?string $filename): bool
    {
        return ImageStorage::delete($filename, 'avis');
    }
}
