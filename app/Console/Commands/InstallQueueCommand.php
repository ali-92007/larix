<?php

namespace Alhadi\Commission\app\Console\Commands;

class InstallQueueCommand
{
    public string $signature   = 'install:queue';
    public string $description = 'Install Laravel Queue support into the project';

    protected array $requiredPackages = [
        'illuminate/queue'    => '^13',
        'illuminate/bus'      => '^13',
        'illuminate/pipeline' => '^13',
        'illuminate/cache'    => '^13',
    ];

    public function handle(array $args = []): void
    {
        echo "  \033[33m Installing Queue support...\033[0m\n\n";

        $this->installPackages();
        $this->publishConfig();
        $this->publishBootstrap();
        $this->publishWorkerCommand();
        $this->publishMigration();
        $this->updateAppBootstrap();
        $this->appendEnv();
        $this->registerInKernel();

        echo "\n  \033[32m Queue installed successfully!\033[0m\n";
        echo "\n  Next steps:\n";
        echo "    1. Run \033[33mphp artisan migrate\033[0m to create the jobs table\n";
        echo "    2. Run \033[33mphp artisan queue:work\033[0m to start processing jobs\n";
        echo "    3. Set \033[33mQUEUE_CONNECTION\033[0m in .env (database | sync | redis)\n\n";
    }

    // ---------------------------------------------------------------

    protected function installPackages(): void
    {
        echo "  \033[34m[1/7]\033[0m Installing composer packages...\n";

        $packages = implode(' ', array_map(
            fn($pkg, $ver) => escapeshellarg("{$pkg}:{$ver}"),
            array_keys($this->requiredPackages),
            $this->requiredPackages
        ));

        $composerJson = base_path('composer.json');
        $data = json_decode(file_get_contents($composerJson), true);

        $changed = false;
        foreach ($this->requiredPackages as $pkg => $ver) {
            if (!isset($data['require'][$pkg])) {
                $data['require'][$pkg] = $ver;
                $changed = true;
                echo "    + Added: {$pkg}\n";
            } else {
                echo "    ✓ Already exists: {$pkg}\n";
            }
        }

        if ($changed) {
            file_put_contents(
                $composerJson,
                json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
            );

            echo "\n    Running composer install...\n";
            passthru('composer install -d ' . escapeshellarg(base_path()) . ' -q');
            echo "    \033[32mDone.\033[0m\n";
        }
    }

    protected function publishConfig(): void
    {
        echo "\n  \033[34m[2/7]\033[0m Publishing config/queue.php...\n";

        $path = base_path('config/queue.php');

        if (file_exists($path)) {
            echo "    ✓ Already exists, skipping.\n";
            return;
        }

        file_put_contents($path, $this->queueConfigStub());
        echo "    + Created: config/queue.php\n";
    }

    protected function publishBootstrap(): void
    {
        echo "\n  \033[34m[3/7]\033[0m Publishing bootstrap/queue.php...\n";

        $path = base_path('bootstrap/queue.php');

        if (file_exists($path)) {
            echo "    ✓ Already exists, skipping.\n";
            return;
        }

        file_put_contents($path, $this->queueBootstrapStub());
        echo "    + Created: bootstrap/queue.php\n";
    }

    protected function publishWorkerCommand(): void
    {
        echo "\n  \033[34m[4/7]\033[0m Publishing queue:work command...\n";

        $path = base_path('app/Console/Commands/QueueWorkCommand.php');

        if (file_exists($path)) {
            echo "    ✓ Already exists, skipping.\n";
            return;
        }

        file_put_contents($path, $this->queueWorkCommandStub());
        echo "    + Created: app/Console/Commands/QueueWorkCommand.php\n";
    }

    protected function publishMigration(): void
    {
        echo "\n  \033[34m[5/7]\033[0m Publishing jobs table migration...\n";

        $migrationsPath = base_path('database/migrations');
        $existing = glob($migrationsPath . '/*_create_jobs_table.php');

        if (!empty($existing)) {
            echo "    ✓ Already exists, skipping.\n";
            return;
        }

        $fileName = date('Y_m_d_His') . '_create_jobs_table.php';
        file_put_contents("{$migrationsPath}/{$fileName}", $this->jobsMigrationStub());
        echo "    + Created: database/migrations/{$fileName}\n";
    }

    protected function updateAppBootstrap(): void
    {
        echo "\n  \033[34m[6/7]\033[0m Hooking bootstrap/queue.php into bootstrap/app.php...\n";

        $appPath = base_path('bootstrap/app.php');
        $content = file_get_contents($appPath);
        $tag     = '// [queue]';

        if (str_contains($content, $tag)) {
            echo "    ✓ Already hooked, skipping.\n";
            return;
        }

        $inject = "\n// [queue]\n\$queueManager = require __DIR__ . '/queue.php';\n";

        // Inject just before "return \$container;"
        $content = str_replace(
            'return $container;',
            $inject . "\nreturn \$container;",
            $content
        );

        file_put_contents($appPath, $content);
        echo "    + Injected queue bootstrap into bootstrap/app.php\n";
    }

    protected function appendEnv(): void
    {
        echo "\n  \033[34m[7/7]\033[0m Appending queue vars to .env...\n";

        $envPath = base_path('.env');
        $content = file_exists($envPath) ? file_get_contents($envPath) : '';

        $vars = [
            'QUEUE_CONNECTION' => 'database',
            'QUEUE_FAILED_TABLE' => 'failed_jobs',
            'QUEUE_RETRY_AFTER' => '90',
        ];

        $added = false;
        foreach ($vars as $key => $value) {
            if (!str_contains($content, $key . '=')) {
                $content .= "\n{$key}={$value}";
                echo "    + {$key}={$value}\n";
                $added = true;
            } else {
                echo "    ✓ {$key} already set\n";
            }
        }

        if ($added) {
            file_put_contents($envPath, rtrim($content) . "\n");
        }
    }

    protected function registerInKernel(): void
    {
        $kernelPath = base_path('app/Console/Kernel.php');
        $content    = file_get_contents($kernelPath);

        $useStatement = 'use Alhadi\Commission\app\Console\Commands\QueueWorkCommand;';
        $classEntry   = 'QueueWorkCommand::class,';

        if (str_contains($content, 'QueueWorkCommand')) {
            return;
        }

        // Add use statement after last use
        $content = preg_replace(
            '/(use Alhadi\\\\Commission\\\\app\\\\Console\\\\Commands\\\\[^;]+;)(?!.*use Alhadi)/s',
            '$1' . "\n" . $useStatement,
            $content
        );

        // Add to $commands array
        $content = str_replace(
            'ServeCommand::class,',
            'ServeCommand::class,' . "\n        " . $classEntry,
            $content
        );

        file_put_contents($kernelPath, $content);
    }

    // ---------------------------------------------------------------
    // Stubs
    // ---------------------------------------------------------------

    protected function queueConfigStub(): string
    {
        return <<<'PHP'
<?php

return [

    'default' => env('QUEUE_CONNECTION', 'database'),

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver'       => 'database',
            'connection'   => env('DB_CONNECTION', 'mysql'),
            'table'        => 'jobs',
            'queue'        => 'default',
            'retry_after'  => (int) env('QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'redis' => [
            'driver'      => 'redis',
            'connection'  => 'default',
            'queue'       => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('QUEUE_RETRY_AFTER', 90),
            'block_for'   => null,
            'after_commit' => false,
        ],

    ],

    'failed' => [
        'driver'     => env('QUEUE_FAILED_DRIVER', 'database'),
        'database'   => env('DB_CONNECTION', 'mysql'),
        'table'      => env('QUEUE_FAILED_TABLE', 'failed_jobs'),
    ],

];
PHP;
    }

    protected function queueBootstrapStub(): string
    {
        return <<<'PHP'
<?php

global $container;

use Illuminate\Queue\Capsule\Manager as QueueCapsule;
use Illuminate\Queue\Failed\DatabaseFailedJobProvider;
use Illuminate\Queue\QueueServiceProvider;

// ---------------------------------------------------------------
// Queue Manager
// ---------------------------------------------------------------
$queueCapsule = new QueueCapsule($container);

foreach (config('queue.connections', []) as $name => $config) {
    $queueCapsule->addConnection($config, $name);
}

$queueCapsule->setAsGlobal();

$container->instance('queue', $queueCapsule->getQueueManager());
$container->instance('queue.connection', $queueCapsule->getQueueManager()->connection());

// ---------------------------------------------------------------
// Failed Job Provider (database driver)
// ---------------------------------------------------------------
$container->singleton('queue.failer', function () use ($container) {
    $config = config('queue.failed');
    return new DatabaseFailedJobProvider(
        $container->make('db'),
        $config['database'] ?? env('DB_CONNECTION', 'mysql'),
        $config['table']    ?? 'failed_jobs'
    );
});

return $queueCapsule;
PHP;
    }

    protected function queueWorkCommandStub(): string
    {
        return <<<'PHP'
<?php

namespace Alhadi\Commission\app\Console\Commands;

use Illuminate\Queue\Worker;
use Illuminate\Queue\WorkerOptions;

class QueueWorkCommand
{
    public string $signature   = 'queue:work';
    public string $description = 'Start processing jobs on the queue';

    public function handle(array $args = []): void
    {
        global $container;

        $connection = $this->getOption($args, '--connection', config('queue.default', 'database'));
        $queue      = $this->getOption($args, '--queue', 'default');
        $sleep      = (int) $this->getOption($args, '--sleep', '3');
        $tries      = (int) $this->getOption($args, '--tries', '3');
        $timeout    = (int) $this->getOption($args, '--timeout', '60');
        $memory     = (int) $this->getOption($args, '--memory', '128');

        echo "  \033[32mQueue worker started.\033[0m\n";
        echo "  Connection: {$connection} | Queue: {$queue}\n";
        echo "  Press Ctrl+C to stop.\n\n";

        /** @var \Illuminate\Queue\QueueManager $manager */
        $manager = $container->make('queue');

        $worker = new Worker(
            $manager,
            $container->make('events'),
            $container->make('queue.failer'),
            function () { return false; }   // isDownForMaintenance
        );

        $options = new WorkerOptions(
            name: 'default',
            backoff: 0,
            memory: $memory,
            timeout: $timeout,
            sleep: $sleep,
            maxTries: $tries,
            force: false,
            stopWhenEmpty: false,
        );

        $worker->daemon($connection, $queue, $options);
    }

    protected function getOption(array $args, string $name, mixed $default): string
    {
        foreach ($args as $arg) {
            if (str_starts_with($arg, $name . '=')) {
                return substr($arg, strlen($name) + 1);
            }
        }
        return (string) $default;
    }
}
PHP;
    }

    protected function jobsMigrationStub(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

return new class {

    public function up(): void
    {
        // Jobs table
        Capsule::schema()->create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        // Failed jobs table
        Capsule::schema()->create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Capsule::schema()->dropIfExists('jobs');
        Capsule::schema()->dropIfExists('failed_jobs');
    }
};
PHP;
    }
}
