<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// A reverse proxy may forward missing files or custom error pages here
// before the installer has created vendor/autoload.php.
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
if (preg_match('~^/+(?:composer[.](?:json|lock)$|artisan$|install[.]sh$|(?:resources|vendor|bootstrap|config|database|scripts|tests)(?:/|$))~i', $path)) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}

$autoload = __DIR__.'/../vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    exit('SiapCPNS sedang disiapkan.');
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $autoload;

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
