<?php

use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;

global $container;

$config = new Repository;

$filesystem = new Filesystem;

$configPath = __DIR__ . '/../config';

if ($filesystem->isDirectory($configPath)) {
    foreach ($filesystem->files($configPath) as $file) {
        $file_conf = $filesystem->name($file);

        $config->set($file_conf, require $file->getRealPath());
    }
}

$container->instance('config', $config);
$container->bind(\Illuminate\Contracts\Config\Repository::class, function () use ($config) {
    return $config;
});
return $config;