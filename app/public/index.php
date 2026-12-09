<?php

declare(strict_types=1);

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use WomBrix\AccountStorage;
use WomBrix\ApiTables;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\EmbeddedTargets;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$request = Request::createFromGlobals();
$proxy = (string) getenv('WOMBRIX_TRUSTED_PROXY');
Request::setTrustedProxies($proxy === '' ? [] : [$proxy], Request::HEADER_X_FORWARDED_PROTO);
$session = new Session(new NativeSessionStorage([
    'name' => '__Host-wombrix',
    'cookie_secure' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]));
$dataDirectory = '/var/lib/wombrix';
$frames = EmbeddedTargets::fromEnvironment(
    getenv('WOMBRIX_IFRAME_MODE'),
    getenv('WOMBRIX_IFRAME_ORIGINS'),
    getenv('WOMBRIX_EMBEDDED_URLS'),
);
$sourcesFile = $dataDirectory.'/api-sources.json';
$sources = is_readable($sourcesFile) ? json_decode((string) file_get_contents($sourcesFile), true) : [];
$tables = new ApiTables(is_array($sources) ? $sources : []);
$core = new Core(
    (string) getenv('WOMBRIX_VERSION'),
    file_get_contents(dirname(__DIR__).'/desktop.html'),
    new DesktopAccess(
        $session,
        LocalAccounts::fromDirectory($dataDirectory),
        new AccountStorage($dataDirectory),
        new WorkspaceEndpoint($frames, $tables),
    ),
);
$core->handle($request)->prepare($request)->send();
