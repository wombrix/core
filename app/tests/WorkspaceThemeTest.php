<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\WorkspaceTheme;

final class WorkspaceThemeTest extends TestCase
{
    public function testAcceptsUnsetAndIndividualHexColors(): void
    {
        self::assertTrue(WorkspaceTheme::isValid([]));
        self::assertTrue(WorkspaceTheme::isValid([
            'background' => '#aabbcc',
            'tileBackground' => '#123456',
            'tileText' => '#DDEEFF',
        ]));
    }

    public function testRejectsUnexpectedFieldsAndNonHexColors(): void
    {
        self::assertFalse(WorkspaceTheme::isValid(false));
        self::assertFalse(WorkspaceTheme::isValid(['unknown' => '#000000']));
        self::assertFalse(WorkspaceTheme::isValid(['tileText' => 123456]));
        self::assertFalse(WorkspaceTheme::isValid(['background' => '#123']));
        self::assertFalse(WorkspaceTheme::isValid(['background' => 'url(https://example.org)']));
    }
}
