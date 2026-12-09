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

final class CoreTest extends TestCase
{
    public function testHealthIdentifiesTheRunningRelease(): void
    {
        $response = $this->core()->handle(Request::create('/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame(['status' => 'ok', 'version' => '1.2.3'], json_decode($response->getContent(), true));
    }

    public function testUnknownRouteReturnsNotFound(): void
    {
        $response = $this->core()->handle(Request::create('/missing'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testReadOnlyRoutesRejectPost(): void
    {
        foreach (['/', '/health'] as $path) {
            $response = $this->core()->handle(Request::create($path, 'POST'));

            self::assertSame(405, $response->getStatusCode());
            self::assertSame('GET', $response->headers->get('Allow'));
        }
    }

    public function testLogoutAndTablesOnlyAcceptTheirIntendedMethods(): void
    {
        $core = $this->core();
        $logout = $core->handle(Request::create('/logout'));
        self::assertSame(405, $logout->getStatusCode());
        self::assertSame('POST', $logout->headers->get('Allow'));
        $table = $core->handle(Request::create('/api/table', 'POST'));
        self::assertSame(405, $table->getStatusCode());
        self::assertSame('GET', $table->headers->get('Allow'));
    }

    private function core(): Core
    {
        return new Core('1.2.3', '', new DesktopAccess(new Session(new MockArraySessionStorage()), new LocalAccounts('', []), new AccountStorage('/unused'), new WorkspaceEndpoint()));
    }
}
