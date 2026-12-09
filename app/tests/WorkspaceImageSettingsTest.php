<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WomBrix\WorkspaceEndpoint;
use WomBrix\WorkspaceStore;

final class WorkspaceImageSettingsTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADklEQVR4nGOoAwMGCAUAKWYF6Y6N2VsAAAAASUVORK5CYII=';

    public function testValidatesAndPersistsWorkspaceBackgroundImages(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-image-');
        unlink($path);
        $endpoint = new WorkspaceEndpoint();
        $store = new WorkspaceStore($path);
        $tab = ['id' => 'workspace', 'title' => 'Workspace', 'brix' => []];
        $put = static fn (int $revision, mixed $image): Request => Request::create(
            '/api/workspace',
            'PUT',
            content: json_encode(['revision' => $revision, 'tabs' => [$tab], 'settings' => [
                'backgroundImage' => $image,
                'theme' => ['background' => '#eeccaa'],
            ]], JSON_THROW_ON_ERROR),
        );

        try {
            self::assertSame(422, $endpoint->handle($put(0, 'https://example.net/image.jpg'), $store)->getStatusCode());
            self::assertSame(200, $endpoint->handle($put(0, self::PNG), $store)->getStatusCode());
            $get = Request::create('/api/workspace');
            $stored = json_decode($endpoint->handle($get, $store)->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(self::PNG, $stored['settings']['backgroundImage']);
            self::assertSame(200, $endpoint->handle($put(1, null), $store)->getStatusCode());
            $stored = json_decode($endpoint->handle($get, $store)->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(['backgroundImage' => null, 'theme' => ['background' => '#eeccaa']], $stored['settings']);
        } finally {
            @unlink($path);
            @unlink($path.'.lock');
        }
    }
}
