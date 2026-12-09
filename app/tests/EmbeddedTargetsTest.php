<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\EmbeddedTargets;

final class EmbeddedTargetsTest extends TestCase
{
    public function testValidatesAndNormalizesHttpsOrigins(): void
    {
        foreach ([
            'https://EXAMPLE.COM:443/admin/' => 'https://example.com',
            'HTTPS://example.COM:444/admin#test' => 'https://example.com:444',
            'https://example.COM./admin' => 'https://example.com.',
            'https://192.0.2.1/admin' => 'https://192.0.2.1',
            'https://[2001:0db8:0::1]/admin' => 'https://[2001:db8::1]',
            'https://[::ffff:c000:201]/' => 'https://[::ffff:c000:201]',
            'https://[::192.0.2.1]/' => 'https://[::c000:201]',
            'https://[::ffff:192.0.2.1]/' => 'https://[::ffff:c000:201]',
        ] as $url => $origin) {
            self::assertSame($origin, EmbeddedTargets::origin($url), $url);
        }

        foreach ([
            '', 'http://example.test', 'https://user@example.test/', 'https://user:pass@example.test/',
            'https://trusted.test\\@evil.test/', 'https://*.example.test/', 'https://example.test%2e/',
            'https://127.1/', 'https://0177.0.0.1/', 'https://2130706433/', 'https://0x7f000001/',
            'https://[not-ipv6]/', 'https://example.test:99999/', 'javascript:alert(1)',
        ] as $url) {
            self::assertNull(EmbeddedTargets::origin($url), $url);
        }
    }

    public function testConfigurationDistinguishesUnconfiguredManagedAndLegacyRestrictions(): void
    {
        $url = 'https://EXAMPLE.COM:443/admin';
        self::assertTrue(EmbeddedTargets::fromEnvironment(false, false, false)->allows($url));
        self::assertTrue(EmbeddedTargets::fromEnvironment('self-service', 'https://other.example', 'https://old.example')->allows($url));
        self::assertFalse(EmbeddedTargets::fromEnvironment(false, false, '')->allows($url));
        self::assertFalse(EmbeddedTargets::fromEnvironment('', false, ' ')->allows($url));
        self::assertFalse(EmbeddedTargets::fromEnvironment('invalid', 'https://EXAMPLE.COM', false)->allows($url));
        $legacy = EmbeddedTargets::fromEnvironment(false, false, $url);
        self::assertTrue($legacy->allows($url));
        self::assertFalse($legacy->allows($url.'/'));
        $oldParsing = EmbeddedTargets::fromEnvironment(false, false, ' https://example.com/,HTTPS://example.com/');
        self::assertFalse($oldParsing->allows('https://example.com/'));
        self::assertFalse($oldParsing->allows('HTTPS://example.com/'));
        $mixedLegacy = EmbeddedTargets::fromEnvironment(false, false, 'https://first.example/, https://ignored.example/,https://last.example/');
        self::assertTrue($mixedLegacy->allows('https://first.example/'));
        self::assertFalse($mixedLegacy->allows('https://ignored.example/'));
        self::assertTrue($mixedLegacy->allows('https://last.example/'));
        self::assertTrue(EmbeddedTargets::fromEnvironment('', false, false)->allows($url));
        $managed = EmbeddedTargets::fromEnvironment('managed', ' https://example.com/, https://bad.test/path, https://query.test?x, https://fragment.test#y', false);
        self::assertTrue($managed->allows($url));
        self::assertFalse($managed->allows('https://example.com:8443/admin'));
        self::assertFalse($managed->allows('https://bad.test/path'));
        self::assertFalse($managed->allows('https://query.test/'));
        self::assertFalse($managed->allows('https://fragment.test/'));
        self::assertFalse($managed->allows('http://example.com/admin'));
        self::assertFalse(EmbeddedTargets::fromEnvironment('managed', '', $url)->allows($url));
        self::assertTrue(EmbeddedTargets::fromEnvironment('managed', 'https://example.com', false)->allows($url));
    }
}
