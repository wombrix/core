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

final class DesktopAccessTest extends TestCase
{
    public function testSessionProtectsTheDesktopAndLogout(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $access = new DesktopAccess($session, new LocalAccounts(password_hash('correct', PASSWORD_DEFAULT), []), new AccountStorage('/unused'), new WorkspaceEndpoint());
        $core = new Core('1.2.3', '<body><main>Desktop</main></body>', $access);

        $anonymous = $core->handle(Request::create('https://localhost/'));
        self::assertSame(303, $anonymous->getStatusCode());
        self::assertSame('/login', $anonymous->headers->get('Location'));
        self::assertSame(403, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => '', 'password' => 'correct']))->getStatusCode());
        self::assertSame(403, $core->handle(Request::create('http://localhost/login'))->getStatusCode());

        $form = $core->handle(Request::create('https://localhost/login'));
        self::assertSame(200, $form->getStatusCode());
        self::assertStringContainsString('<main><h1>WomBrix</h1><form method="post" action="/login" novalidate>', $form->getContent());
        self::assertStringContainsString('<label>Passwort <input type="password" name="password" required autocomplete="current-password"></label><button>Anmelden</button></form></main></html>', $form->getContent());
        self::assertStringContainsString('<label>Benutzername <input name="username" value="operator" autocomplete="username"></label>', $form->getContent());
        $token = $session->get('csrf');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertStringContainsString('<input type="hidden" name="csrf" value="'.$token.'">', $form->getContent());
        self::assertSame(403, $core->handle(Request::create('https://localhost/login', 'POST'))->getStatusCode());
        $invalid = $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token, 'password' => 'wrong']));
        self::assertSame(401, $invalid->getStatusCode());
        self::assertStringContainsString('<p>Anmeldung fehlgeschlagen.</p>', $invalid->getContent());

        self::assertSame(403, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => ['invalid']]))->getStatusCode());
        self::assertSame(401, $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token]))->getStatusCode());
        self::assertSame($token, $session->get('csrf'));
        self::assertSame(200, $core->handle(Request::create('https://localhost/login'))->getStatusCode());

        $before = $session->getId();
        $response = $core->handle(Request::create('https://localhost/login', 'POST', ['csrf' => $token, 'password' => 'correct']));
        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/', $response->headers->get('Location'));
        self::assertNotSame($before, $session->getId());
        self::assertNotSame($token, $session->get('csrf'));

        $desktop = $core->handle(Request::create('https://localhost/'));
        self::assertStringContainsString('<main>Desktop</main>', $desktop->getContent());
        self::assertStringContainsString('no-store', $desktop->headers->get('Cache-Control'));
        self::assertStringContainsString('<form method="post" action="/logout"><input type="hidden" name="csrf" value="'.$session->get('csrf').'"><button type="submit" class="icon-button" aria-label="Abmelden" title="Abmelden">', $desktop->getContent());
        self::assertStringContainsString('<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="', $desktop->getContent());
        self::assertStringContainsString('</svg></button></form></body>', $desktop->getContent());
        self::assertSame(403, $core->handle(Request::create('https://localhost/logout', 'POST', ['csrf' => $token]))->getStatusCode());
        $logout = $core->handle(Request::create('https://localhost/logout', 'POST', ['csrf' => $session->get('csrf')]));
        self::assertSame(303, $logout->getStatusCode());
        self::assertSame('/login', $logout->headers->get('Location'));
        self::assertSame('/login', $core->handle(Request::create('https://localhost/'))->headers->get('Location'));
    }

    public function testMissingConfigurationFailsClosed(): void
    {
        $core = new Core('1', '', new DesktopAccess(new Session(new MockArraySessionStorage()), new LocalAccounts('', []), new AccountStorage('/unused'), new WorkspaceEndpoint()));
        self::assertSame(503, $core->handle(Request::create('https://localhost/'))->getStatusCode());
        self::assertSame(200, $core->handle(Request::create('/health'))->getStatusCode());
    }
}
