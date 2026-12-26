<?php

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\CallableDispatcher;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\Contracts\CallableDispatcher as CallableDispatcherContract;
use Illuminate\Routing\Contracts\ControllerDispatcher as ControllerDispatcherContract;
use Illuminate\Support\Facades\Facade;

global $container;

$container = new Container;
Facade::setFacadeApplication($container);

$container->bind(CallableDispatcherContract::class, function ($container) {
    return new CallableDispatcher($container);
});

$container->bind(ControllerDispatcherContract::class, function ($container) {
    return new ControllerDispatcher($container);
});

// 1. Load config first (database.php depends on config())
require __DIR__ . '/config.php';

// 2. Boot the event dispatcher
$dispatcher = new Dispatcher($container);
$container->instance('events', $dispatcher);

// 3. Boot Eloquent
$capsule = require __DIR__ . '/database.php';

return $container;
