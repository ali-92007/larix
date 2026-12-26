<?php
global $dispatcher, $container;
$router = new \Illuminate\Routing\Router($dispatcher, $container);

$container->instance('router', $router);
$container->bind(\Illuminate\Routing\Router::class, function () use ($router) {
    return $router;
});


require_once __DIR__ . '/../routes/web.php';

return $router;