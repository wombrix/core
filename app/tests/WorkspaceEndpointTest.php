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
        self::assertSame("frame-ancestors 'none'; frame-src https://files.example:8443 https://other.example", $core->handle(Request::create('https://localhost/'))->headers->get('Content-Security-Policy'));
        self::assertSame(['revision' => 0, 'brix' => []], json_decode($core->handle($get)->getContent(), true));
        $item = ['id' => 'a', 'type' => 'link-collection', 'width' => 2, 'height' => 2, 'config' => [
            'title' => 'Arbeit',
            'links' => [['title' => 'Beispiel', 'url' => 'https://example.org/', 'icon' => '⭐']],
        ]];

        $put = static fn (mixed $payload, string $csrf = 'token') => Request::create(
            'https://localhost/api/workspace', 'PUT', server: ['HTTP_X_CSRF_TOKEN' => $csrf], content: json_encode($payload)
        );
        try {
            self::assertSame(403, $core->handle($put(['revision' => 0, 'brix' => [$item]], 'bad'))->getStatusCode());
            foreach ([
                [],
                ['revision' => '0'],
                ['revision' => 0],
                ['revision' => 0, 'brix' => ['a' => $item]],
                ['revision' => 0, 'brix' => [[], $item]],
                ['revision' => 0, 'brix' => [array_replace($item, ['id' => ''])]],
                ['revision' => 0, 'brix' => [$item, $item]],
                ['revision' => 0, 'brix' => [array_replace($item, ['type' => 'unknown'])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['type' => 'markdown'])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['type' => 'api-table'])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['config' => []])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['width' => 3])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['height' => '2'])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['config' => ['title' => 'T']])]],
                ['revision' => 0, 'brix' => [array_replace($item, ['config' => ['title' => 'T', 'links' => ['a' => []]]])]],
            ] as $invalid) {
                self::assertSame(422, $core->handle($put($invalid))->getStatusCode());
            }
            foreach ([
                ['url' => null], ['title' => null], ['icon' => 'unknown'], ['url' => 'javascript:alert(1)'], ['url' => 'https:invalid'],
            ] as $invalid) {
                $invalidItem = $item;
                $invalidItem['config']['links'][0] = array_replace($item['config']['links'][0], $invalid);
                self::assertSame(422, $core->handle($put(['revision' => 0, 'brix' => [$invalidItem]]))->getStatusCode());
            }
            $second = array_replace($item, ['id' => 'b', 'config' => ['title' => 'Privat', 'links' => []]]);
            unset($second['width'], $second['height']);
            $notes = ['id' => 'c', 'type' => 'markdown', 'config' => ['title' => 'Notizen', 'content' => '**Text**']];
            $frame = ['id' => 'frame', 'type' => 'embedded-application', 'config' => ['title' => 'Dateien', 'url' => 'https://files.example:8443/app']];
            $emptyFrame = ['id' => 'new', 'type' => 'embedded-application', 'config' => ['title' => 'Neue Anwendung', 'url' => '']];
            foreach ([null, 'https://files.example:8443/not-approved'] as $url) {
                $invalidFrame = $frame;
                $invalidFrame['config']['url'] = $url;
                self::assertSame(422, $core->handle($put(['revision' => 0, 'brix' => [$invalidFrame]]))->getStatusCode());
            }
            $table = ['id' => 'table', 'type' => 'api-table', 'config' => ['title' => 'Tabelle', 'source' => 'orders']];
            $brix = [$item, $second, $notes, $frame, $emptyFrame, $table];
            $request = $put(['revision' => 0, 'brix' => $brix]);
            self::assertSame(['revision' => 1, 'brix' => $brix], json_decode($core->handle($request)->getContent(), true));
            self::assertSame(409, $core->handle($request)->getStatusCode());
            self::assertSame(['revision' => 1, 'brix' => $brix], json_decode($core->handle($get)->getContent(), true));
            $restricted = new WorkspaceEndpoint(new EmbeddedTargets(['https://files.example:8443/other']));
            $current = json_decode($restricted->handle($get, new WorkspaceStore($path))->getContent(), true);
            self::assertSame(['title' => 'Dateien', 'url' => '', 'revoked' => true], $current['brix'][3]['config']);
            self::assertSame(200, $restricted->handle($put($current), new WorkspaceStore($path))->getStatusCode());

            foreach (['{', 'null', '{}', '{"revision":1}', '{"revision":1,"brix":{"id":1}}'] as $invalidState) {
                file_put_contents($path, $invalidState);
                self::assertSame(503, $core->handle($get)->getStatusCode());
            }
            $unavailable = new WorkspaceEndpoint();
            self::assertSame(503, $unavailable->handle($put(['revision' => 0, 'brix' => []]), new WorkspaceStore($path.'/missing/state'))->getStatusCode());
        } finally {
            if (is_file($path)) unlink($path);
            if (is_file($path.'.lock')) unlink($path.'.lock');
            rmdir($directory.'/workspace');
            rmdir($directory);
        }
    }
}
