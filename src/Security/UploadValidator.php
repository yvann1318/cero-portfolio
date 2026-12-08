<?php

declare(strict_types=1);

namespace App\Security;

use finfo;
use RuntimeException;

final class UploadValidator
{
    private const MAX_SIZE_BYTES = 8 * 1024 * 1024;

    // Au-delà, le décodage dépasse la mémoire allouée par ImageProcessor (~8,3 Mo par mégapixel).
    private const MAX_PIXELS = 25_000_000;

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function validate(string $tmpName, int $size, int $error): string
    {
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > self::MAX_SIZE_BYTES) {
            throw new RuntimeException('Fichier trop volumineux (8 Mo maximum).');
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Échec du téléversement, réessayez.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpName);

        if ($mimeType === false || !in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new RuntimeException('Type de fichier non autorisé (JPG, PNG ou WebP uniquement).');
        }

        $dimensions = getimagesize($tmpName);
        if ($dimensions === false || $dimensions[0] * $dimensions[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Image trop grande (25 mégapixels maximum).');
        }

        return $tmpName;
    }
}
