<?php

namespace App\Console\Commands;

class InstallCacheCommand
{
    public string $signature = 'install:cache';
    public string $description = 'Install optional Cache support and its drivers';

    public function handle(array $args = []): void
    {
        $this->installPackages();
        $this->publishConfig();
        $this->publishBootstrap();
        $this->prepareDirectories();
        $this->publishMigration();
        $this->appendEnv();

        echo "\n  Cache support installed successfully.\n";
        echo "  Default driver: file\n";
        echo "  Run php artisan migrate if you want to use the database driver.\n";
        echo "  Configure CACHE_STORE in .env (file | database | array).\n";
    }

    protected function installPackages(): void
    {
        $composer = base_path('composer.json');
        $data = json_decode((string) file_get_contents($composer), true);

        if (!is_array($data)) {
            throw new \RuntimeException('Unable to read composer.json.');
        }

        if (isset($data['require']['illuminate/cache'])) {
            echo "  Cache package already declared.\n";
            return;
        }

        $command = 'composer require illuminate/cache:^13 -d ' . escapeshellarg(base_path())
            . ' --no-interaction';
        passthru($command, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('Composer failed to install illuminate/cache.');
        }
    }

    protected function publishConfig(): void
    {
        $path = base_path('config/cache.php');
        if (is_file($path)) {
            echo "  config/cache.php already exists; keeping it.\n";
            return;
        }

        $stub = <<<'PHP'
<?php

return [
    'default' => env('CACHE_STORE', 'file'),

    'stores' => [
        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'file' => [
            'driver' => 'file',
            'path' => base_path('storage/framework/cache/data'),
            'lock_path' => base_path('storage/framework/cache/data'),
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],
    ],

    'prefix' => env('CACHE_PREFIX', 'larix_cache_'),
];
PHP;
        $this->write($path, $stub);
    }

    protected function publishBootstrap(): void
    {
        $path = base_path('bootstrap/cache.php');
        if (is_file($path)) {
            echo "  bootstrap/cache.php already exists; keeping it.\n";
            return;
        }

        $stub = <<<'PHP'
<?php

use Illuminate\Cache\CacheManager;
use Illuminate\Filesystem\Filesystem;

global $container;

if (!$container->bound('files')) {
    $container->instance('files', new Filesystem);
}

$cacheManager = new CacheManager($container);

$container->instance('cache', $cacheManager);
$container->bind('cache.store', function ($container) use ($cacheManager) {
    return $cacheManager->store();
});

return $cacheManager;
PHP;
        $this->write($path, $stub);
    }

    protected function prepareDirectories(): void
    {
        $path = base_path('storage/framework/cache/data');
        if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new \RuntimeException('Unable to create the cache directory.');
        }
        echo "  Cache directory is ready.\n";
    }

    protected function publishMigration(): void
    {
        $directory = base_path('database/migrations');
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create database/migrations.');
        }

        if (glob($directory . '/*_create_cache_table.php')) {
            echo "  Cache migration already exists; skipping.\n";
            return;
        }

        $name = date('Y_m_d_His') . '_create_cache_table.php';
        $stub = <<<'PHP'
<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Capsule::schema()->create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Capsule::schema()->create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    public function down(): void
    {
        Capsule::schema()->dropIfExists('cache_locks');
        Capsule::schema()->dropIfExists('cache');
    }
};
PHP;
        $this->write($directory . DIRECTORY_SEPARATOR . $name, $stub);
    }

    protected function appendEnv(): void
    {
        $path = base_path('.env');
        $content = is_file($path) ? (string) file_get_contents($path) : '';
        $values = [
            'CACHE_STORE' => 'file',
            'CACHE_PREFIX' => 'larix_cache_',
            'DB_CACHE_TABLE' => 'cache',
        ];

        foreach ($values as $key => $value) {
            if (!preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/m', $content)) {
                $content = rtrim($content) . "\n{$key}={$value}\n";
            }
        }

        if (file_put_contents($path, ltrim($content)) === false) {
            throw new \RuntimeException('Unable to update .env.');
        }
    }

    protected function write(string $path, string $contents): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create directory: {$directory}");
        }

        if (file_put_contents($path, $contents) === false) {
            throw new \RuntimeException("Unable to write file: {$path}");
        }
    }
}
