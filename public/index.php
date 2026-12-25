<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$requestPath = '/'.trim($requestPath, '/');

if ($requestPath === '/install' || str_starts_with($requestPath, '/install/')) {
    require __DIR__.'/install.php';

    return;
}

// Without a configuration Laravel cannot boot at all: send a fresh install to the setup page.
if (! is_file(__DIR__.'/../.env')
    && ! is_file(__DIR__.'/../storage/app/shelfvault/installed.lock')
    && (string) getenv('APP_KEY') === ''
) {
    header('Location: '.rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/').'/install.php', true, 302);

    return;
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
