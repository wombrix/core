<?php

declare(strict_types=1);

use Symfony\Component\HttpFoundation\Request;
use WomBrix\Core;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$request = Request::createFromGlobals();
$core = new Core((string) getenv('WOMBRIX_VERSION'), file_get_contents(__DIR__.'/desktop.html'));
$core->handle($request)->prepare($request)->send();
