<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\WorkspaceBackgroundImage;

final class WorkspaceBackgroundImageTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADklEQVR4nGOoAwMGCAUAKWYF6Y6N2VsAAAAASUVORK5CYII=';
    private const JPEG = '/9j/4AAQSkZJRgABAgAAAQABAAD//gAQTGF2YzU5LjM3LjEwMAD/2wBDAAgEBAQEBAUFBQUFBQYGBgYGBgYGBgYHBwcICAgHBwcGBgcHCAgICAkJCQgICAgJCQoKCgwMCwsODg4RERT/xABLAAEBAAAAAAAAAAAAAAAAAAAAAgEBAAAAAAAAAAAAAAAAAAAAABABAAAAAAAAAAAAAAAAAAAAABEBAAAAAAAAAAAAAAAAAAAAAP/AABEIAAIAAgMBEgACEgADEgD/2gAMAwEAAhEDEQA/AJAB/9k=';
    private const WEBP = 'UklGRiQAAABXRUJQVlA4IBgAAABQAQCdASoCAAIAAgA0JaQABHQAAP5oAAA=';

    public function testAcceptsUnsetAndSupportedImages(): void
    {
        self::assertTrue(WorkspaceBackgroundImage::isValid(null));
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::PNG));
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/jpeg;base64,'.self::JPEG));
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/webp;base64,'.self::WEBP));
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::pngWithSize(300)));
    }

    public function testRejectsUnsupportedMimeTypesAndMismatchedImages(): void
    {
        foreach ([
            'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>'),
            'data:image/jpeg;base64,'.self::PNG,
            'data:image/png;base64,'.self::WEBP,
            'data:image/webp;base64,'.self::JPEG,
            'data:image/png;base64,'.base64_encode('<html>text</html>'),
            'data:image/png;base64,'.base64_encode(substr(base64_decode(self::PNG, true), 0, 8)),
            'data:image/png;base64,'.'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
        ] as $invalid) {
            self::assertFalse(WorkspaceBackgroundImage::isValid($invalid));
        }
    }

    public function testRejectsMalformedDataUrlsAndNonCanonicalBase64(): void
    {
        foreach ([
            true,
            1,
            ['data:image/png;base64,'.self::PNG],
            '',
            'https://example.test/background.png',
            'data:image/png;base64,',
            'data:image/png;base64',
            'data:image/png,'.self::PNG,
            'data:image/png;base64,!'.self::PNG,
            'data:image/png;base64,'.self::PNG.'=',
            'data:image/png;base64,'.rtrim(self::PNG, '='),
            'data:image/png;base64,'.substr(self::PNG, 0, -2).'J=',
            'data:image/png;base64,'.self::PNG."\n",
            'data:image/png;charset=UTF-8;base64,'.self::PNG,
        ] as $invalid) {
            self::assertFalse(WorkspaceBackgroundImage::isValid($invalid));
        }
    }

    public function testEnforcesTheDecodedSizeLimit(): void
    {
        $limit = 2 * 1024 * 1024;
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::pngWithSize($limit - 1)));
        self::assertTrue(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::pngWithSize($limit)));
        self::assertFalse(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::pngWithSize($limit + 1)));
        self::assertFalse(WorkspaceBackgroundImage::isValid('data:image/png;base64,'.self::pngWithSize($limit + 2)));
        self::assertFalse(WorkspaceBackgroundImage::isValid('data:image/jpeg;base64,'.self::JPEG.str_repeat('A', 3 * 1024 * 1024)));
    }

    private static function pngWithSize(int $size): string
    {
        $png = base64_decode(self::PNG, true);
        $text = 'tEXt'.'Comment'."\0".str_repeat('a', $size - strlen($png) - 20);
        $chunk = pack('N', strlen($text) - 4).$text.hash('crc32b', $text, true);
        return base64_encode(substr($png, 0, -12).$chunk.substr($png, -12));
    }
}
