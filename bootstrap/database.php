<?php

global $container;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;

$capsule = new Capsule;

$defaultConnection = config('databases.default', 'mysql');
$connections = config('databases.connections', []);

foreach ($connections as $name => $config) {
    $capsule->addConnection($config, $name);
}

$capsule->setEventDispatcher(new Dispatcher(new Container));
$capsule->setAsGlobal();
$capsule->bootEloquent();

$container->instance('db', $capsule);

// Set default connection
$capsule->getDatabaseManager()->setDefaultConnection($defaultConnection);

return $capsule;
