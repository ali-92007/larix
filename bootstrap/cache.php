<?php

use Illuminate\Cache\CacheManager;
use Illuminate\Filesystem\Filesystem;

global $container;

// Illuminate's file cache store expects the filesystem service in the container.
if (!$container->bound('files')) {
    $container->instance('files', new Filesystem);
}

$cacheManager = new CacheManager($container);

$container->instance('cache', $cacheManager);
$container->bind('cache.store', function ($container) use ($cacheManager) {
    return $cacheManager->store();
});

return $cacheManager;
