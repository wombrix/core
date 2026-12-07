<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WomBrix\Core;

final class CoreTest extends TestCase
{
    public function testHealthIdentifiesTheRunningRelease(): void
    {
        $response = (new Core('1.2.3', ''))->handle(Request::create('/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame(['status' => 'ok', 'version' => '1.2.3'], json_decode($response->getContent(), true));
    }

    public function testRootServesTheFrontend(): void
    {
        $response = (new Core('1.2.3', '<main>WomBrix</main>'))->handle(Request::create('/'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<main>WomBrix</main>', $response->getContent());
    }

    public function testUnknownRouteReturnsNotFound(): void
    {
        $response = (new Core('1.2.3', ''))->handle(Request::create('/missing'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testReadOnlyRoutesRejectPost(): void
    {
        foreach (['/', '/health'] as $path) {
            $response = (new Core('1.2.3', ''))->handle(Request::create($path, 'POST'));

            self::assertSame(405, $response->getStatusCode());
            self::assertSame('GET', $response->headers->get('Allow'));
        }
    }
}
