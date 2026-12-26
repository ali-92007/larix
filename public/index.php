<?php

$GLOBALS['START'] = microtime(true);

require __DIR__ . '/../vendor/autoload.php';

$envPath = __DIR__ . '/../.env';
if (is_file($envPath)) {
    Dotenv\\Dotenv::createUnsafeImmutable(dirname(__DIR__))->safeLoad();
}

$app = require __DIR__ . '/../bootstrap/app.php';
$app->run();
