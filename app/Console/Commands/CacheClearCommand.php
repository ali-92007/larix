<?php

namespace App\Console\Commands;

class CacheClearCommand
{
    public string $signature = 'cache:clear';
    public string $description = 'Flush the default cache store';

    public function handle(array $args = []): void
    {
        if (!function_exists('config') || !function_exists('base_path') || !isset($GLOBALS['container'])) {
            throw new \RuntimeException('The application is not bootstrapped.');
        }

        $bootstrap = base_path('bootstrap/cache.php');
        if (!is_file($bootstrap)) {
            throw new \RuntimeException('Cache is not installed. Run php artisan install:cache first.');
        }

        require_once $bootstrap;

        $store = $GLOBALS['container']->make('cache.store');
        if (!$store->flush()) {
            throw new \RuntimeException('Unable to clear the cache store.');
        }

        echo "  Cache cleared successfully.\n";
    }
}
