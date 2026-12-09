<?php

declare(strict_types=1);

// Executed inside the disposable Compose container.
$password = 'wombrix-compose-smoke';
file_put_contents('/var/lib/wombrix/password.hash', password_hash($password, PASSWORD_DEFAULT));
chmod('/var/lib/wombrix/password.hash', 0644);
mkdir('/var/lib/wombrix/workspace', 0777);
chmod('/var/lib/wombrix/workspace', 0777);
$extraPassword = 'second-compose-account';
file_put_contents('/var/lib/wombrix/accounts.json', json_encode([
    'ella' => password_hash($extraPassword, PASSWORD_DEFAULT),
], JSON_THROW_ON_ERROR));
chmod('/var/lib/wombrix/accounts.json', 0644);
mkdir('/var/lib/wombrix/accounts/ella', 0777);
chmod('/var/lib/wombrix/accounts/ella', 0777);

function send(string $path, string $method = 'GET', array $headers = [], string $body = ''): array
{
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => array_merge(['X-Forwarded-Proto: https'], $headers),
        'content' => $body,
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 5,
    ]]);
    $content = file_get_contents('http://127.0.0.1'.$path, false, $context);
    return [$http_response_header, $content];
}

function check(bool $result, string $description): void
{
    if (!$result) {
        throw new RuntimeException($description);
    }
}

function cookie(array $headers): string
{
    foreach (array_reverse($headers) as $header) {
        if (preg_match('/^Set-Cookie: (__Host-wombrix=[^;]+);/i', $header, $match)) {
            check(str_contains(strtolower($header), '; secure'), 'Session cookie must be secure');
            check(str_contains(strtolower($header), '; httponly'), 'Session cookie must be HTTP-only');
            return 'Cookie: '.$match[1];
        }
    }
    throw new RuntimeException('Session cookie missing');
}

function csrf(string $form): string
{
    check((bool) preg_match('/name="csrf" value="([a-f0-9]{64})"/', $form, $match), 'CSRF token missing');
    return $match[1];
}

[$headers, $form] = send('/login');
check(str_contains($headers[0], '200'), 'Login form unavailable');
[$headers] = send('/login', 'POST', [cookie($headers), 'Content-Type: application/x-www-form-urlencoded'],
    http_build_query(['csrf' => csrf($form), 'password' => $password]));
check(str_contains($headers[0], '303') && in_array('Location: /', $headers, true), 'Password login failed');
$cookieHeader = cookie($headers);

[$headers, $desktop] = send('/', headers: [$cookieHeader]);
check(str_contains($headers[0], '200'), 'Authenticated desktop unavailable');
$workspaceHeaders = [$cookieHeader, 'Content-Type: application/json', 'X-CSRF-Token: '.csrf($desktop)];
$brix = ['id' => 'smoke', 'type' => 'link-collection', 'config' => [
    'title' => 'WomBrix', 'links' => [['title' => 'Core', 'url' => 'https://github.com/wombrix/core', 'icon' => '']],
]];
$state = ['revision' => 0, 'tabs' => [
    ['id' => 'workspace', 'title' => 'Workspace', 'brix' => []],
    ['id' => 'smoke-tab', 'title' => 'Smoke', 'brix' => [$brix]],
]];
[$headers, $saved] = send('/api/workspace', 'PUT', $workspaceHeaders, json_encode($state, JSON_THROW_ON_ERROR));
check(str_contains($headers[0], '200'), 'Workspace update failed');
$state['revision'] = 1;
check(json_decode($saved, true, flags: JSON_THROW_ON_ERROR) === $state, 'Unexpected saved workspace');
[$headers, $loaded] = send('/api/workspace', headers: [$cookieHeader]);
check(str_contains($headers[0], '200'), 'Workspace reload failed');
check($loaded === $saved, 'Workspace configuration was not persisted');

[$headers, $form] = send('/login');
[$headers] = send('/login', 'POST', [cookie($headers), 'Content-Type: application/x-www-form-urlencoded'],
    http_build_query(['csrf' => csrf($form), 'username' => 'ella', 'password' => $extraPassword]));
check(str_contains($headers[0], '303') && in_array('Location: /', $headers, true), 'Named account login failed');
$extraCookie = cookie($headers);
[$headers, $loaded] = send('/api/workspace?account=operator', headers: [$extraCookie]);
check(str_contains($headers[0], '200'), 'Named account could not load its workspace');
$extraState = ['revision' => 0, 'tabs' => [['id' => 'workspace', 'title' => 'Workspace', 'brix' => []]]];
check(json_decode($loaded, true, flags: JSON_THROW_ON_ERROR) === $extraState,
    'Named account accessed the existing operator workspace');

[$headers, $desktop] = send('/', headers: [$extraCookie]);
check(str_contains($headers[0], '200'), 'Named account desktop unavailable');
$extraHeaders = [$extraCookie, 'Content-Type: application/json', 'X-CSRF-Token: '.csrf($desktop)];
[$headers] = send('/api/workspace?account=operator', 'PUT', $extraHeaders, json_encode($extraState, JSON_THROW_ON_ERROR));
check(str_contains($headers[0], '200'), 'Named account could not save its workspace');
[$headers, $loaded] = send('/api/workspace', headers: [$cookieHeader]);
check(str_contains($headers[0], '200') && $loaded === $saved, 'Named account changed the operator workspace');
