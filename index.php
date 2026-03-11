<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/**
 * Permite correr en:
 * - Desarrollo local: /laravel_app/public (base en ../)
 * - Hosting compartido (InfinityFree): /htdocs/index.php + core en /htdocs/laravel_app
 */
$appBasePath = dirname(__DIR__);
if (!file_exists($appBasePath . '/vendor/autoload.php')) {
    $candidate = __DIR__ . '/laravel_app';
    if (file_exists($candidate . '/vendor/autoload.php')) {
        $appBasePath = $candidate;
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appBasePath . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appBasePath . '/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appBasePath . '/bootstrap/app.php';

// Si el front controller vive en /htdocs (hosting compartido), fuerza el
// public_path al directorio actual para que asset(), @vite y manifest
// apunten a /htdocs/build en lugar de /laravel_app/public.
if (method_exists($app, 'usePublicPath')) {
    $app->usePublicPath(__DIR__);
}

$app->handleRequest(Request::capture());
