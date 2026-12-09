<?php

declare(strict_types=1);

namespace WomBrix;

final class WorkspaceTheme
{
    private const FIELDS = ['background', 'tileBackground', 'tileText'];

    public static function isValid(mixed $theme): bool
    {
        if (!is_array($theme)) {
            return false;
        }
        foreach ($theme as $name => $color) {
            if (!in_array($name, self::FIELDS, true) || !self::isColor($color)) {
                return false;
            }
        }

        return true;
    }

    public static function isColor(mixed $color): bool
    {
        return is_string($color) && preg_match('/\A#[0-9a-f]{6}\z/i', $color) === 1;
    }
}
