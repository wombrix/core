<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WomBrix\WorkspaceEndpoint;
use WomBrix\WorkspaceStore;

final class BrixAppearanceEndpointTest extends TestCase
{
    public function testBrixAppearanceChangesOneInstance(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-brix-theme-');
        unlink($path);
        $endpoint = new WorkspaceEndpoint();
        $store = new WorkspaceStore($path);
        $one = ['id' => 'one', 'type' => 'markdown', 'config' => ['title' => 'A', 'content' => 'Hallo']];
        $two = ['id' => 'two', 'type' => 'markdown', 'config' => ['title' => 'B', 'content' => 'Hallo']];
        $put = static fn (int $revision, mixed $appearance): Request => Request::create(
            '/api/workspace',
            'PUT',
            content: json_encode(['revision' => $revision, 'tabs' => [[
                'id' => 'workspace',
                'title' => 'Workspace',
                'brix' => [[...$one, 'appearance' => $appearance], $two],
            ]]], JSON_THROW_ON_ERROR),
        );

        try {
            self::assertSame(422, $endpoint->handle($put(0, ['text' => 'transparent']), $store)->getStatusCode());
            $appearance = ['background' => '#223344', 'text' => null, 'image' => null];
            self::assertSame(200, $endpoint->handle($put(0, $appearance), $store)->getStatusCode());
            $get = Request::create('/api/workspace');
            $stored = json_decode($endpoint->handle($get, $store)->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame([[...$one, 'appearance' => $appearance], $two], $stored['tabs'][0]['brix']);
            self::assertSame(200, $endpoint->handle($put(1, ['background' => null]), $store)->getStatusCode());
        } finally {
            @unlink($path);
            @unlink($path.'.lock');
        }
    }
    public function testLegacyUnknownAppearanceIsIgnoredWithoutLosingContent(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-legacy-brix-theme-');
        $brix = ['id' => 'one', 'type' => 'markdown', 'width' => 2, 'config' => ['title' => 'Alt', 'content' => 'Bestand']];
        $legacy = ['revision' => 7, 'brix' => [[...$brix, 'appearance' => ['image' => 'https://example.net/image.jpg']]]];
        file_put_contents($path, json_encode($legacy, JSON_THROW_ON_ERROR));

        try {
            $endpoint = new WorkspaceEndpoint();
            $response = $endpoint->handle(Request::create('/api/workspace'), new WorkspaceStore($path));
            self::assertSame(200, $response->getStatusCode());
            $result = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(7, $result['revision']);
            self::assertSame([$brix], $result['tabs'][0]['brix']);
            self::assertSame($legacy, json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR));
        } finally {
            unlink($path);
        }
    }

}
