<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\BrixAppearance;

final class BrixAppearanceTest extends TestCase
{
    public function testValidatesOverridesIndependently(): void
    {
        self::assertTrue(BrixAppearance::isValid([]));
        self::assertTrue(BrixAppearance::isValid(['background' => '#AABBCD', 'text' => null, 'image' => null]));
        self::assertFalse(BrixAppearance::isValid(''));
        self::assertFalse(BrixAppearance::isValid(['background' => '#FFFF']));
        self::assertFalse(BrixAppearance::isValid(['image' => 'https://example.net/image.jpg']));
        self::assertFalse(BrixAppearance::isValid(['unexpected' => '#FFFFFF']));
    }
}
