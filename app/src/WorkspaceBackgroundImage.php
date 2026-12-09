<?php

declare(strict_types=1);

namespace WomBrix;

final class WorkspaceBackgroundImage
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    private const MIME_TYPES = [
        'data:image/png;base64' => IMAGETYPE_PNG,
        'data:image/jpeg;base64' => IMAGETYPE_JPEG,
        'data:image/webp;base64' => IMAGETYPE_WEBP,
    ];

    public static function isValid(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        $maxLength = strlen('data:image/jpeg;base64,') + 4 * intdiv(self::MAX_BYTES + 2, 3);
        if (!is_string($value) || strlen($value) > $maxLength) {
            return false;
        }

        $parts = explode(',', $value, 2);
        $type = self::MIME_TYPES[$parts[0]] ?? null;
        $encoded = $parts[1] ?? '';
        if ($type === null || $encoded === '') {
            return false;
        }

        $bytes = base64_decode($encoded, true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES || base64_encode($bytes) !== $encoded) {
            return false;
        }

        $image = @getimagesizefromstring($bytes);
        return ($image[2] ?? null) === $type;
    }
}
