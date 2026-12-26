<?php
$GLOBALS['START'] = microtime(true);

require __DIR__ . '/../vendor/autoload.php';
// Load .env file for local development (outside Docker)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $dotenv = Dotenv\Dotenv::createUnsafeImmutable(__DIR__ . '/../');
    $dotenv->load();
}

$container = include __DIR__ . '/../bootstrap/app.php';
$router    = include __DIR__ . '/../bootstrap/router.php';

$request  = Illuminate\Http\Request::capture();
$response = $router->dispatch($request);

$response->send();
