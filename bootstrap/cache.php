<?php

use Illuminate\Cache\CacheManager;

global $container;

$cacheManager = new CacheManager($container);

$container->instance('cache', $cacheManager);
$container->bind('cache.store', function ($container) use ($cacheManager) {
    return $cacheManager->store();
});

return $cacheManager;
