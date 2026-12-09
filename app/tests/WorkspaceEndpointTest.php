<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WomBrix\AccountStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\EmbeddedTargets;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;
use WomBrix\WorkspaceStore;

final class WorkspaceEndpointTest extends TestCase
{
    public function testSettingsAreValidatedAndStoredInTheirOwnWorkspace(): void
    {
        $firstPath = tempnam(sys_get_temp_dir(), 'wombrix-');
        $secondPath = tempnam(sys_get_temp_dir(), 'wombrix-');
        unlink($firstPath);
        unlink($secondPath);
        $endpoint = new WorkspaceEndpoint();
        $first = new WorkspaceStore($firstPath);
        $second = new WorkspaceStore($secondPath);
        $get = Request::create('https://localhost/api/workspace');
        $put = static fn (array $workspace) => Request::create(
            'https://localhost/api/workspace', 'PUT', content: json_encode($workspace)
        );
        $default = ['revision' => 0, 'tabs' => [['id' => 'workspace', 'title' => 'Workspace', 'brix' => []]]];

        try {
            foreach ([null, ['foo'], ['title' => null], ['title' => '  ']] as $settings) {
                self::assertSame(422, $endpoint->handle($put([...$default, 'settings' => $settings]), $first)->getStatusCode());
            }

            $personal = [...$default, 'settings' => ['title' => 'Projekte']];
            $response = $endpoint->handle($put($personal), $first);
            self::assertSame(200, $response->getStatusCode());
            $personal['revision'] = 1;
            self::assertSame($personal, json_decode($response->getContent(), true));
            self::assertSame($personal, json_decode($endpoint->handle($get, $first)->getContent(), true));
            self::assertSame($default, json_decode($endpoint->handle($get, $second)->getContent(), true));

            $other = [...$default, 'settings' => ['theme' => ['tileText' => '#000000']]];
            self::assertSame(200, $endpoint->handle($put($other), $second)->getStatusCode());

            $layout = $default;
            $layout['revision'] = 1;
            $layout['tabs'][0]['title'] = 'Links';
            $response = $endpoint->handle($put($layout), $first);
            self::assertSame(200, $response->getStatusCode());
            $layout['revision'] = 2;
            self::assertSame([...$layout, 'settings' => $personal['settings']], json_decode($response->getContent(), true));
            $other['revision'] = 1;
            self::assertSame($other, json_decode($endpoint->handle($get, $second)->getContent(), true));
            $other['settings']['title'] = 'Privat';
            self::assertSame(200, $endpoint->handle($put($other), $second)->getStatusCode());
            $other['revision'] = 2;
            self::assertSame($other, json_decode($endpoint->handle($get, $second)->getContent(), true));
        } finally {
            foreach ([$firstPath, $firstPath.'.lock', $secondPath, $secondPath.'.lock'] as $path) {
                if (is_file($path)) unlink($path);
            }
        }
    }

    public function testOnlyAuthenticatedCsrfProtectedChangesPersist(): void
    {
        $directory = sys_get_temp_dir().'/wombrix-'.bin2hex(random_bytes(6));
        mkdir($directory.'/workspace', 0700, true);
        $path = $directory.'/workspace/state.json';
        $session = new Session(new MockArraySessionStorage());
        $targets = new EmbeddedTargets(['https://files.example:8443/app', 'https://other.example/', 'https://name:secret@files.example/', 'https://name@files.example/', 'http://example.org/', 'bad']);
        $accounts = new LocalAccounts(password_hash('operator password', PASSWORD_DEFAULT), []);
        $core = new Core('1', '', new DesktopAccess(
            $session,
            $accounts,
            new AccountStorage($directory),
            new WorkspaceEndpoint($targets),
        ));
        $get = Request::create('https://localhost/api/workspace');
        self::assertSame(401, $core->handle($get)->getStatusCode());

        self::assertSame(401, $core->handle(Request::create('https://localhost/api/table?source=unknown'))->getStatusCode());
        $session->set('account', LocalAccounts::OPERATOR);
        $session->set('account_credentials', $accounts->fingerprint(LocalAccounts::OPERATOR));
        self::assertSame(404, $core->handle(Request::create('https://localhost/api/table?source=unknown'))->getStatusCode());
        $session->set('csrf', 'token');
        self::assertSame("frame-ancestors 'none'; frame-src 'self'", $core->handle(Request::create('https://localhost/'))->headers->get('Content-Security-Policy'));
        $tab = static fn (mixed $brix, string $id = 'workspace', string $title = 'Workspace') => ['id' => $id, 'title' => $title, 'brix' => $brix];
        $document = static fn (mixed $brix, int $revision = 0) => ['revision' => $revision, 'tabs' => [$tab($brix)]];
        self::assertSame($document([]), json_decode($core->handle($get)->getContent(), true));
        $item = ['id' => 'a', 'type' => 'link-collection', 'width' => 2, 'height' => 2, 'config' => [
            'title' => 'Arbeit',
            'links' => [
                ['title' => 'Beispiel', 'url' => 'https://example.org/', 'icon' => '⭐'],
                ['title' => 'Symbol', 'url' => 'https://example.org/', 'icon' => 'icon:star'],
                ['title' => 'Emoji', 'url' => 'https://example.org/', 'icon' => str_repeat('🧪', 16)],
                ['title' => 'Ohne', 'url' => 'https://example.org/', 'icon' => ''],
            ],
        ]];

        $put = static fn (mixed $payload, string $csrf = 'token') => Request::create(
            'https://localhost/api/workspace', 'PUT', server: ['HTTP_X_CSRF_TOKEN' => $csrf], content: json_encode($payload)
        );
        try {
            self::assertSame(403, $core->handle($put($document([$item]), 'bad'))->getStatusCode());
            foreach ([
                [],
                ['revision' => '0'],
                ['revision' => 0],
                ['revision' => 0, 'brix' => []],
                ['revision' => 0, 'tabs' => ['a' => $tab([])]],
                ['revision' => 0, 'tabs' => []],
                ['revision' => 0, 'tabs' => [[]]],
                ['revision' => 0, 'tabs' => [$tab([], '')]],
                ['revision' => 0, 'tabs' => [$tab([]), $tab([])]],
                ['revision' => 0, 'tabs' => [$tab([], 'tab', '  ')]],
                ['revision' => 0, 'tabs' => [array_replace($tab([]), ['title' => false])]],
                ['revision' => 0, 'tabs' => [array_replace($tab([]), ['brix' => null])]],
                ['revision' => 0, 'tabs' => [$tab([$item]), $tab([$item], 'work')]],
                $document(['a' => $item]),
                $document([[], $item]),
                $document([array_replace($item, ['id' => ''])]),
                $document([$item, $item]),
                $document([array_replace($item, ['type' => 'unknown'])]),
                $document([array_replace($item, ['type' => 'markdown'])]),
                $document([array_replace($item, ['type' => 'api-table'])]),
                $document([array_replace($item, ['config' => []])]),
                $document([array_replace($item, ['width' => 0])]),
                $document([array_replace($item, ['width' => -1])]),
                $document([array_replace($item, ['width' => false])]),
                $document([array_replace($item, ['width' => '3'])]),
                $document([array_replace($item, ['width' => 1.5])]),
                $document([array_replace($item, ['width' => 9007199254740992])]),
                $document([array_replace($item, ['height' => '2'])]),
                $document([array_replace($item, ['config' => ['title' => 'T']])]),
                $document([array_replace($item, ['config' => ['title' => 'T', 'links' => ['a' => []]]])]),
            ] as $invalid) {
                self::assertSame(422, $core->handle($put($invalid))->getStatusCode());
            }
            foreach ([
                ['url' => null], ['title' => null], ['icon' => 1], ['icon' => null], ['icon' => str_repeat('🧪', 17)], ['url' => 'javascript:alert(1)'], ['url' => 'https:invalid'],
            ] as $invalid) {
                $invalidItem = $item;
                $invalidItem['config']['links'][0] = array_replace($item['config']['links'][0], $invalid);
                self::assertSame(422, $core->handle($put($document([$invalidItem])))->getStatusCode());
            }
            $second = array_replace($item, ['id' => 'b', 'config' => ['title' => 'Privat', 'links' => []]]);
            unset($second['width'], $second['height']);
            $notes = ['id' => 'c', 'type' => 'markdown', 'config' => ['title' => 'Notizen', 'content' => '**Text**']];
            $frame = ['id' => 'frame', 'type' => 'embedded-application', 'config' => ['title' => 'Dateien', 'url' => 'https://files.example:8443/app']];
            $emptyFrame = ['id' => 'new', 'type' => 'embedded-application', 'config' => ['title' => 'Neue Anwendung', 'url' => '']];
            foreach ([null, 'https://files.example:8443/not-approved'] as $url) {
                $invalidFrame = $frame;
                $invalidFrame['config']['url'] = $url;
                self::assertSame(422, $core->handle($put($document([$invalidFrame])))->getStatusCode());
            }
            $table = ['id' => 'table', 'type' => 'api-table', 'config' => ['title' => 'Tabelle', 'source' => 'orders']];
            $current = ['revision' => 0, 'tabs' => [$tab([$item, $second, $notes]), $tab([$frame, $emptyFrame, $table], 'apps', 'Anwendungen')]];
            $request = $put($current);
            $current['revision'] = 1;
            $presented = $current;
            $presented['tabs'][1]['brix'][0]['config'] += [
                'origin' => 'https://files.example:8443',
                'frameStatus' => 'allowed',
                'frameUrl' => '/api/frame?id=frame',
            ];
            $presented['tabs'][1]['brix'][1]['config'] += ['origin' => null, 'frameStatus' => 'empty'];
            self::assertSame($presented, json_decode($core->handle($request)->getContent(), true));
            self::assertSame(409, $core->handle($request)->getStatusCode());
            self::assertSame($presented, json_decode($core->handle($get)->getContent(), true));
            $restricted = new WorkspaceEndpoint(new EmbeddedTargets(['https://files.example:8443/other']));
            $store = new WorkspaceStore($path);
            $current = json_decode($restricted->handle($get, $store)->getContent(), true);
            self::assertSame([
                'title' => 'Dateien',
                'url' => 'https://files.example:8443/app',
                'origin' => 'https://files.example:8443',
                'frameStatus' => 'blocked',
                'frameApproved' => true,
            ], $current['tabs'][1]['brix'][0]['config']);
            self::assertSame(200, $restricted->handle($put($current), $store)->getStatusCode());

            $legacy = ['revision' => 9, 'brix' => [$item, $notes, $frame]];
            file_put_contents($path, json_encode($legacy));
            $legacyView = $legacy['brix'];
            $legacyView[2]['config'] += ['origin' => 'https://files.example:8443', 'frameStatus' => 'pending'];
            self::assertSame($document($legacyView, 9), json_decode($core->handle($get)->getContent(), true));
            self::assertSame($legacy, json_decode(file_get_contents($path), true));
            $migrated = ['revision' => 9, 'tabs' => [$tab($legacy['brix']), $tab([$table], 'apps')]];
            self::assertSame(200, $core->handle($put($migrated))->getStatusCode());

            $loss = ['revision' => 10, 'tabs' => [$tab([])]];
            $response = $core->handle($put($loss));
            self::assertSame(422, $response->getStatusCode());
            self::assertSame(['error' => 'populated_tab'], json_decode($response->getContent(), true));
            $migrated['revision'] = 10;
            $view = $migrated;
            $view['tabs'][0]['brix'][2] = $legacyView[2];
            self::assertSame($view, json_decode($core->handle($get)->getContent(), true));

            $migrated = ['revision' => 10, 'tabs' => [$tab([$table, $item, $notes, $frame], 'apps')]];
            self::assertSame(200, $core->handle($put($migrated))->getStatusCode());
            $migrated['revision'] = 11;
            self::assertSame($migrated, json_decode(file_get_contents($path), true));

            array_pop($migrated['tabs'][0]['brix']);
            $response = $core->handle($put($migrated));
            self::assertSame(200, $response->getStatusCode());
            $migrated['revision'] = 12;
            self::assertSame($migrated, json_decode($response->getContent(), true));

            foreach (['{', 'null', '{}', '{"revision":1}', '{"revision":1,"brix":{"id":1}}', '{"revision":1,"tabs":[]}'] as $invalidState) {
                file_put_contents($path, $invalidState);
                self::assertSame(503, $core->handle($get)->getStatusCode());
            }
            $unavailable = new WorkspaceEndpoint();
            self::assertSame(503, $unavailable->handle($put($document([])), new WorkspaceStore($path.'/missing/state'))->getStatusCode());
        } finally {
            if (is_file($path)) unlink($path);
            if (is_file($path.'.lock')) unlink($path.'.lock');
            rmdir($directory.'/workspace');
            rmdir($directory);
        }
    }

    public function testWorkspacePersistsAndValidatesIndependentTabColumnCounts(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-');
        $endpoint = new WorkspaceEndpoint();
        $store = new WorkspaceStore($path);
        $get = Request::create('https://localhost/api/workspace');
        $put = static fn (array $tabs, int $revision = 0) => Request::create(
            'https://localhost/api/workspace', 'PUT', content: json_encode(['revision' => $revision, 'tabs' => $tabs])
        );
        $notes = ['id' => 'notes', 'type' => 'markdown', 'width' => 2, 'config' => ['title' => 'Notizen', 'content' => 'Text']];
        $legacy = ['revision' => 0, 'brix' => [$notes]];
        file_put_contents($path, json_encode($legacy));
        $first = ['id' => 'workspace', 'title' => 'Workspace', 'brix' => [$notes]];
        $second = ['id' => 'other', 'title' => 'Andere', 'brix' => [], 'columns' => 5];
        try {
            self::assertSame(['revision' => 0, 'tabs' => [$first]], json_decode($endpoint->handle($get, $store)->getContent(), true));
            foreach ([null, false, '2', 1.5, 0, -1, 9007199254740992] as $invalidColumns) {
                self::assertSame(422, $endpoint->handle($put([$first + ['columns' => $invalidColumns]]), $store)->getStatusCode());
            }
            self::assertSame($legacy, json_decode(file_get_contents($path), true));
            $tabs = [$first + ['columns' => 1], $second];
            self::assertSame(200, $endpoint->handle($put($tabs), $store)->getStatusCode());
            self::assertSame(['revision' => 1, 'tabs' => $tabs], json_decode($endpoint->handle($get, $store)->getContent(), true));
            $tabs[0]['columns'] = 2;
            $tabs[0]['brix'][0]['width'] = 9007199254740991;
            $tabs[1]['columns'] = 9007199254740991;
            self::assertSame(200, $endpoint->handle($put($tabs, 1), $store)->getStatusCode());
            self::assertSame(['revision' => 2, 'tabs' => $tabs], json_decode(file_get_contents($path), true));
            $tabs[1]['brix'] = $tabs[0]['brix'];
            $tabs[1]['columns'] = 1;
            $tabs[0]['brix'] = [];
            self::assertSame(200, $endpoint->handle($put($tabs, 2), $store)->getStatusCode());
            self::assertSame(['revision' => 3, 'tabs' => $tabs], json_decode($endpoint->handle($get, $store)->getContent(), true));
        } finally {
            unlink($path);
            if (is_file($path.'.lock')) unlink($path.'.lock');
        }
    }
}
