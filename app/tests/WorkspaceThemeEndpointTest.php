<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WomBrix\WorkspaceEndpoint;
use WomBrix\WorkspaceStore;

final class WorkspaceThemeEndpointTest extends TestCase
{
    public function testValidatesAndRestoresWorkspaceTheme(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-');
        unlink($path);
        $endpoint = new WorkspaceEndpoint();
        $store = new WorkspaceStore($path);
        $tab = ['id' => 'workspace', 'title' => 'Workspace', 'brix' => []];
        $put = static fn (int $revision, array $theme): Request => Request::create(
            '/api/workspace',
            'PUT',
            content: json_encode(['revision' => $revision, 'tabs' => [$tab], 'settings' => [
                'title' => 'Arbeit',
                'theme' => $theme,
            ]], JSON_THROW_ON_ERROR),
        );
        try {
            self::assertSame(422, $endpoint->handle($put(0, ['background' => 'red']), $store)->getStatusCode());
            self::assertSame(200, $endpoint->handle($put(0, ['background' => '#334455']), $store)->getStatusCode());
            $stored = json_decode($endpoint->handle(Request::create('/api/workspace'), $store)->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(['background' => '#334455'], $stored['settings']['theme']);
            self::assertSame(200, $endpoint->handle($put(1, []), $store)->getStatusCode());
            $reset = json_decode($endpoint->handle(Request::create('/api/workspace'), $store)->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(['title' => 'Arbeit', 'theme' => []], $reset['settings']);
        } finally {
            @unlink($path);
            @unlink($path.'.lock');
        }
    }

}
