<?php

declare(strict_types=1);

final class ImageStorage
{
    private const MAX_FILE_SIZE = 5242880;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const COLLECTIONS = ['avis', 'associations'];

    public static function save(?array $upload, string $collection): ?string
    {
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (!isset($upload['error']) || !is_int($upload['error'])) {
            throw new InvalidArgumentException('Le fichier image est invalide.');
        }

        $error = $upload['error'];
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('L’image ne doit pas depasser 5 Mo.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Le televersement de l’image a echoue.');
        }

        $fileSize = $upload['size'] ?? null;
        if (!is_int($fileSize)) {
            throw new InvalidArgumentException('Le fichier image est invalide.');
        }
        if ($fileSize <= 0 || $fileSize > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('L’image ne doit pas depasser 5 Mo.');
        }
        if (!isset($upload['tmp_name']) || !is_string($upload['tmp_name'])
            || $upload['tmp_name'] === '' || !is_uploaded_file($upload['tmp_name'])) {
            throw new InvalidArgumentException('Le fichier image est invalide.');
        }
        $temporaryPath = $upload['tmp_name'];

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        if (!is_string($mimeType) || !isset(self::MIME_EXTENSIONS[$mimeType])) {
            throw new InvalidArgumentException('Formats acceptes : JPG, PNG ou WEBP.');
        }

        $imageInfo = @getimagesize($temporaryPath);
        if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mimeType) {
            throw new InvalidArgumentException('Le fichier choisi n’est pas une image valide.');
        }
        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if ($width <= 0 || $height <= 0 || $width > 10000 || $height > 10000
            || $width * $height > 50000000) {
            throw new InvalidArgumentException('La resolution de l’image est trop grande.');
        }

        $directory = self::directory($collection);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Le dossier de stockage des images est indisponible.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer l’image.');
        }

        return $filename;
    }

    public static function delete(?string $filename, string $collection): bool
    {
        if ($filename === null || $filename === '') {
            return true;
        }
        if (!self::isValidFilename($filename)) {
            error_log('AgriLoop: nom de fichier image invalide lors de la suppression.');
            return false;
        }

        $path = self::directory($collection) . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            return true;
        }
        if (!unlink($path)) {
            error_log('AgriLoop: impossible de supprimer une image.');
            return false;
        }

        return true;
    }

    public static function isValidFilename(string $filename): bool
    {
        return preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename) === 1;
    }

    private static function directory(string $collection): string
    {
        if (!in_array($collection, self::COLLECTIONS, true)) {
            throw new InvalidArgumentException('Dossier de stockage image invalide.');
        }

        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . $collection;
    }
}
