<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;

final class DesktopAccessTest extends TestCase
{
    public function testSessionProtectsTheDesktopAndLogout(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $access = new DesktopAccess($session, password_hash('correct', PASSWORD_DEFAULT));
        $core = new Core('1.2.3', '<body><main>Desktop</main></body>', $access);

        self::assertSame('/login', $core->handle(Request::create('https://localhost/'))->headers->get('Location'));
        self::assertSame(403, $core->handle(Request::create('http://localhost/login'))->getStatusCode());

        $form = $core->handle(Request::create('https://localhost/login'));
        self::assertSame(200, $form->getStatusCode());
        self::assertStringContainsString('type="password"', $form->getContent());
        $token = $session->get('csrf');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertSame(403, $core->handle(Request::create('https://localhost/login', 'POST'))->getStatusCode());
        self::assertSame(401, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token, 'password' => 'wrong']))->getStatusCode());

        self::assertSame(403, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => ['invalid']]))->getStatusCode());
        self::assertSame(401, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token]))->getStatusCode());
        self::assertSame($token, $session->get('csrf'));
        self::assertSame(200, $core->handle(Request::create('https://localhost/login'))->getStatusCode());

        $before = $session->getId();
        $response = $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token, 'password' => 'correct']));
        self::assertSame('/', $response->headers->get('Location'));
        self::assertNotSame($before, $session->getId());
        self::assertNotSame($token, $session->get('csrf'));

        $desktop = $core->handle(Request::create('https://localhost/'));
        self::assertStringContainsString('<main>Desktop</main>', $desktop->getContent());
        self::assertStringContainsString('no-store', $desktop->headers->get('Cache-Control'));
        self::assertStringContainsString((string) $session->get('csrf'), $desktop->getContent());
        self::assertSame(403, $core->handle(Request::create('https://localhost/logout', 'POST', ['csrf' => $token]))->getStatusCode());
        self::assertSame('/login', $core->handle(Request::create('https://localhost/logout', 'POST', ['csrf' => $session->get('csrf')]))->headers->get('Location'));
        self::assertSame('/login', $core->handle(Request::create('https://localhost/'))->headers->get('Location'));
    }

    public function testMissingConfigurationFailsClosed(): void
    {
        $core = new Core('1', '', new DesktopAccess(new Session(new MockArraySessionStorage()), ''));
        self::assertSame(503, $core->handle(Request::create('https://localhost/'))->getStatusCode());
        self::assertSame(200, $core->handle(Request::create('/health'))->getStatusCode());
    }
}
