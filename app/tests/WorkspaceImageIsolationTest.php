<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WomBrix\AccountStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;

final class WorkspaceImageIsolationTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADklEQVR4nGOoAwMGCAUAKWYF6Y6N2VsAAAAASUVORK5CYII=';
    private const WEBP = 'data:image/webp;base64,UklGRiQAAABXRUJQVlA4IBgAAABQAQCdASoCAAIAAgA0JaQABHQAAP5oAAA=';

    public function testEachSignedInAccountOwnsItsSettingsAndImages(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-media-');
        unlink($path);
        mkdir($path.'/workspace', 0700, true);
        mkdir($path.'/accounts/alice', 0700, true);
        $accounts = new LocalAccounts(password_hash('operator-test', PASSWORD_DEFAULT), [
            'alice' => password_hash('alice-test', PASSWORD_DEFAULT),
        ]);
        $storage = new AccountStorage($path);
        $login = static function (string $username) use ($accounts, $storage): array {
            $session = new Session(new MockArraySessionStorage());
            $core = new Core('1', '', new DesktopAccess($session, $accounts, $storage, new WorkspaceEndpoint()));
            $core->handle(Request::create('https://localhost/login'));
            $login = $core->handle(Request::create('https://localhost/login', 'POST', [
                'username' => $username,
                'password' => $username.'-test',
                'csrf' => $session->get('csrf'),
            ]));
            self::assertSame(303, $login->getStatusCode());

            return [$core, $session->get('csrf')];
        };
        $read = static function (Core $core, string $attemptedOwner): array {
            $response = $core->handle(Request::create('https://localhost/api/workspace?account='.$attemptedOwner));
            self::assertSame(200, $response->getStatusCode());

            return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        };
        $save = static fn (Core $core, string $csrf, array $update): int => $core->handle(Request::create(
            'https://localhost/api/workspace?account=operator',
            'PUT',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode($update, JSON_THROW_ON_ERROR),
        ))->getStatusCode();

        try {
            [$operator, $operatorCsrf] = $login('operator');
            [$alice, $aliceCsrf] = $login('alice');
            $first = $read($operator, 'alice');
            $second = $read($alice, 'operator');
            $brix = static fn (string $image): array => [
                'id' => 'same-tile-id', 'type' => 'markdown', 'config' => ['title' => 'Notiz', 'content' => ''],
                'appearance' => ['image' => $image],
            ];
            $first['tabs'][0]['brix'] = [$brix(self::WEBP)];
            $second['tabs'][0]['brix'] = [$brix(self::PNG)];
            $operatorSettings = ['title' => 'Betreiber', 'theme' => ['background' => '#114477'], 'backgroundImage' => self::PNG];
            $aliceSettings = ['title' => 'Alice', 'theme' => ['background' => '#ee8877'], 'backgroundImage' => self::WEBP];
            self::assertSame(200, $save($operator, $operatorCsrf, [...$first, 'settings' => $operatorSettings]));
            self::assertSame(422, $save($alice, $aliceCsrf, [...$second, 'settings' => ['backgroundImage' => 'data:image/png;base64,no']]));
            self::assertSame(200, $save($alice, $aliceCsrf, [...$second, 'settings' => $aliceSettings]));
            self::assertSame($operatorSettings, $read($operator, 'alice')['settings']);
            $second = $read($alice, 'operator');
            self::assertSame($aliceSettings, $second['settings']);
            self::assertSame([$brix(self::PNG)], $second['tabs'][0]['brix']);
            self::assertSame([$brix(self::WEBP)], $read($operator, 'alice')['tabs'][0]['brix']);
            $second['settings']['backgroundImage'] = null;
            self::assertSame(200, $save($alice, $aliceCsrf, $second));
            self::assertNull($read($alice, 'operator')['settings']['backgroundImage']);
            self::assertSame($operatorSettings, $read($operator, 'alice')['settings']);
        } finally {
            foreach ([$path.'/workspace', $path.'/accounts/alice'] as $directory) {
                @unlink($directory.'/state.json');
                @unlink($directory.'/state.json.lock');
                rmdir($directory);
            }
            rmdir($path.'/accounts');
            rmdir($path);
        }
    }
}
