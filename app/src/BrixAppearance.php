<?php

declare(strict_types=1);

namespace WomBrix;

final class BrixAppearance
{
    public static function isValid(mixed $appearance): bool
    {
        if (!is_array($appearance)) {
            return false;
        }
        foreach ($appearance as $name => $value) {
            $valid = match ($name) {
                'background', 'text' => $value === null || WorkspaceTheme::isColor($value),
                'image' => WorkspaceBackgroundImage::isValid($value),
                default => false,
            };
            if (!$valid) {
                return false;
            }
        }

        return true;
    }
}
