<?php

declare(strict_types=1);

final class ProfileFileStorage
{
    private const MAX_FILE_SIZE = 5242880;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public static function save(?array $upload): ?string
    {
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (!isset($upload['error']) || !is_int($upload['error'])) {
            throw new InvalidArgumentException('Le fichier de profil est invalide.');
        }
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('Le fichier ne doit pas depasser 5 Mo.');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Le televersement du fichier de profil a echoue.');
        }

        $fileSize = $upload['size'] ?? null;
        $temporaryPath = $upload['tmp_name'] ?? null;
        if (!is_int($fileSize) || $fileSize <= 0 || $fileSize > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('Le fichier ne doit pas depasser 5 Mo.');
        }
        if (!is_string($temporaryPath) || $temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('Le fichier de profil est invalide.');
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        if (!is_string($mimeType) || !isset(self::MIME_EXTENSIONS[$mimeType])) {
            throw new InvalidArgumentException('Formats acceptes : JPG, PNG, WEBP ou PDF.');
        }

        if ($mimeType === 'application/pdf') {
            $handle = fopen($temporaryPath, 'rb');
            $signature = $handle === false ? false : fread($handle, 5);
            if (is_resource($handle)) {
                fclose($handle);
            }
            if ($signature !== '%PDF-') {
                throw new InvalidArgumentException('Le fichier PDF choisi est invalide.');
            }
        } else {
            $imageInfo = @getimagesize($temporaryPath);
            if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mimeType) {
                throw new InvalidArgumentException("Le fichier choisi n'est pas une image valide.");
            }
            $width = (int) ($imageInfo[0] ?? 0);
            $height = (int) ($imageInfo[1] ?? 0);
            if ($width <= 0 || $height <= 0 || $width > 10000 || $height > 10000
                || $width * $height > 50000000) {
                throw new InvalidArgumentException('La resolution de l’image est trop grande.');
            }
        }

        $directory = self::directory();
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Le dossier de stockage des profils est indisponible.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer le fichier de profil.');
        }

        return $filename;
    }

    public static function delete(?string $filename): bool
    {
        if ($filename === null || $filename === '') {
            return true;
        }
        if (!self::isValidFilename($filename)) {
            error_log('AgriLoop: nom de fichier de profil invalide lors de la suppression.');
            return false;
        }

        $path = self::directory() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            return true;
        }
        if (!unlink($path)) {
            error_log('AgriLoop: impossible de supprimer un fichier de profil.');
            return false;
        }

        return true;
    }

    public static function isValidFilename(string $filename): bool
    {
        return preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/D', $filename) === 1;
    }

    public static function isImageFilename(string $filename): bool
    {
        return preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename) === 1;
    }

    public static function isPdfFilename(string $filename): bool
    {
        return preg_match('/^[a-f0-9]{32}\.pdf$/D', $filename) === 1;
    }

    public static function path(string $filename): string
    {
        if (!self::isValidFilename($filename)) {
            throw new InvalidArgumentException('Nom de fichier de profil invalide.');
        }

        return self::directory() . DIRECTORY_SEPARATOR . $filename;
    }

    private static function directory(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'profiles';
    }
}
