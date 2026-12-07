<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WomBrix\ApiTables;

final class ApiTablesTest extends TestCase
{
    public function testOperatorSourcesAreSelectedByIdAndLimitedToScalarRows(): void
    {
        $url = 'https://api.example/data';
        $expectedIp = '192.168.2.100';
        $response = '[{"name":"Inbox","count":2,"flag":true,"empty":null,"ratio":1.5}]';
        $api = new ApiTables(
            [
                'approved' => ['url' => $url, 'ip' => $expectedIp],
                0 => ['url' => $url, 'ip' => $expectedIp],
                'private_peer' => ['url' => $url, 'ip' => '10.0.0.1'],
                'unspecified' => ['url' => $url, 'ip' => '0.1.1.1'],
                'missing' => [],
                'malformed' => ['url' => 'invalid', 'ip' => $expectedIp],
                'no_ip' => ['url' => $url],
                'ipv6' => ['url' => $url, 'ip' => '::1'],
                'http' => ['url' => 'http://api.example/', 'ip' => $expectedIp],
                'userinfo' => ['url' => 'https://user:pass@api.example/', 'ip' => $expectedIp],
                'numeric_host' => ['url' => 'https://127.0.0.01/', 'ip' => $expectedIp],
                'loopback' => ['url' => $url, 'ip' => '127.0.0.1'],
                'link_local' => ['url' => $url, 'ip' => '169.254.169.254'],
                'multicast' => ['url' => $url, 'ip' => '224.0.0.1'],
            ],
            function (string $target, string $address) use ($url, $expectedIp, &$response): ?string {
                self::assertSame($url, $target);
                self::assertContains($address, [$expectedIp, '10.0.0.1']);
                return $response;
            }
        );
        $request = static fn (string $id) => Request::create('/api/table?'.http_build_query(['source' => $id]));
        $unapproved = $api->handle($request('https://unapproved.example'));
        self::assertSame(404, $unapproved->getStatusCode());
        self::assertSame('{"error":"unknown_source"}', $unapproved->getContent());
        self::assertSame(200, $api->handle($request('private_peer'))->getStatusCode());
        self::assertSame(['rows' => [['name' => 'Inbox', 'count' => 2, 'flag' => true, 'empty' => null, 'ratio' => 1.5]]], json_decode($api->handle($request('approved'))->getContent(), true));
        self::assertSame(404, $api->handle(Request::create('/api/table'))->getStatusCode());
        self::assertSame(404, $api->handle(Request::create('/api/table?source[]=approved'))->getStatusCode());
        foreach (['0', 'unspecified', 'missing', 'malformed', 'no_ip', 'ipv6', 'http', 'userinfo', 'numeric_host', 'loopback', 'link_local', 'multicast'] as $id) {
            self::assertSame(404, $api->handle($request($id))->getStatusCode());
        }
        $response = '[]';
        self::assertSame(['rows' => []], json_decode($api->handle($request('approved'))->getContent(), true));
        foreach ([null, 'false', '{}', '[[]]', '[{"nested":[]}]', '[["not-an-object"]]', '[null]', '[{"value":1e309}]'] as $invalid) {
            $response = $invalid;
            $invalidResponse = $api->handle($request('approved'));
            self::assertSame(502, $invalidResponse->getStatusCode());
            self::assertSame('{"error":"invalid_source_response"}', $invalidResponse->getContent());
        }
        $response = json_encode(array_fill(0, 100, ['one' => 1]));
        self::assertSame(200, $api->handle($request('approved'))->getStatusCode());
        $response = json_encode(array_fill(0, 101, ['one' => 1]));
        $tooLarge = $api->handle($request('approved'));
        self::assertSame(502, $tooLarge->getStatusCode());
        self::assertSame('{"error":"invalid_source_response"}', $tooLarge->getContent());
        $response = json_encode(array_map(static fn (int $index) => ['col'.$index => 1], range(1, 20)));
        self::assertSame(200, $api->handle($request('approved'))->getStatusCode());
        $response = json_encode(array_map(static fn (int $index) => ['col'.$index => 1], range(1, 21)));
        $tooLarge = $api->handle($request('approved'));
        self::assertSame(502, $tooLarge->getStatusCode());
        self::assertSame('{"error":"invalid_source_response"}', $tooLarge->getContent());
    }
}
