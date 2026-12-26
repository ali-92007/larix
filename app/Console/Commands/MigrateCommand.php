<?php

namespace Alhadi\Commission\app\Console\Commands;

use Illuminate\Database\Capsule\Manager as Capsule;

class MigrateCommand
{
    public string $signature = 'migrate';
    public string $description = 'Run the database migrations';

    protected string $migrationsPath;

    public function __construct()
    {
        $this->migrationsPath = base_path('database/migrations');
    }

    public function handle(array $args = []): void
    {
        $subCommand = $args[0] ?? null;

        match ($subCommand) {
            'rollback' => $this->rollback(),
            'fresh'    => $this->fresh(),
            'status'   => $this->status(),
            default    => $this->migrate(),
        };
    }

    protected function migrate(): void
    {
        $this->createDatabaseIfNotExists();
        $this->ensureMigrationsTable();

        $ran   = $this->getRanMigrations();
        $files = $this->getMigrationFiles();
        $batch = $this->getNextBatch();
        $count = 0;

        foreach ($files as $file) {
            $name = basename($file, '.php');

            if (in_array($name, $ran)) {
                continue;
            }

            echo "  Migrating: {$name}\n";

            $migration = require $file;

            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }

            Capsule::table('migrations')->insert([
                'migration' => $name,
                'batch'     => $batch,
            ]);

            echo "  Migrated:  {$name}\n";
            $count++;
        }

        echo $count === 0 ? "\n  Nothing to migrate.\n" : "\n  {$count} migration(s) ran successfully.\n";
    }

    protected function rollback(): void
    {
        $this->ensureMigrationsTable();

        $lastBatch = (int) Capsule::table('migrations')->max('batch');

        if ($lastBatch === 0) {
            echo "  Nothing to rollback.\n";
            return;
        }

        $migrations = Capsule::table('migrations')
            ->where('batch', $lastBatch)
            ->orderByDesc('id')
            ->pluck('migration')
            ->toArray();

        $count = 0;

        foreach ($migrations as $name) {
            $file = $this->migrationsPath . '/' . $name . '.php';

            if (!file_exists($file)) {
                echo "  File not found, skipping: {$name}\n";
                continue;
            }

            echo "  Rolling back: {$name}\n";

            $migration = require $file;

            if (is_object($migration) && method_exists($migration, 'down')) {
                $migration->down();
            }

            Capsule::table('migrations')->where('migration', $name)->delete();

            echo "  Rolled back:  {$name}\n";
            $count++;
        }

        echo "\n  {$count} migration(s) rolled back.\n";
    }

    protected function fresh(): void
    {
        $this->createDatabaseIfNotExists();

        echo "  Dropping all tables...\n";

        $tables = Capsule::connection()->getSchemaBuilder()->getTables();

        Capsule::connection()->getSchemaBuilder()->disableForeignKeyConstraints();

        foreach ($tables as $table) {
            $tableName = is_array($table) ? $table['name'] : $table;
            Capsule::schema()->dropIfExists($tableName);
            echo "  Dropped: {$tableName}\n";
        }

        Capsule::connection()->getSchemaBuilder()->enableForeignKeyConstraints();

        echo "\n  Running migrations...\n";
        $this->migrate();
    }

    protected function status(): void
    {
        $this->ensureMigrationsTable();

        $ran   = $this->getRanMigrations();
        $files = $this->getMigrationFiles();

        echo "\n  " . str_pad('Migration', 58) . "Status\n";
        echo "  " . str_repeat('-', 68) . "\n";

        foreach ($files as $file) {
            $name   = basename($file, '.php');
            $status = in_array($name, $ran) ? "\033[32mRan\033[0m" : "\033[33mPending\033[0m";
            echo "  " . str_pad($name, 58) . $status . "\n";
        }

        echo "\n";
    }

    // ---------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------

    protected function createDatabaseIfNotExists(): void
    {
        $connection = config('databases.default', 'mysql');
        $config     = config('databases.connections.' . $connection);

        if (!$config || $config['driver'] !== 'mysql') {
            return;
        }

        $database  = $config['database'];
        $charset   = $config['charset']   ?? 'utf8mb4';
        $collation = $config['collation'] ?? 'utf8mb4_unicode_ci';

        try {
            $pdo = new \PDO(
                "mysql:host={$config['host']};port={$config['port']}",
                $config['username'],
                $config['password'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET {$charset} COLLATE {$collation}");
            echo "  Database `{$database}` is ready.\n";
        } catch (\PDOException $e) {
            echo "  Could not create database: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    protected function ensureMigrationsTable(): void
    {
        if (!Capsule::schema()->hasTable('migrations')) {
            Capsule::schema()->create('migrations', function ($table) {
                $table->id();
                $table->string('migration');
                $table->integer('batch');
            });
            echo "  Created migrations table.\n";
        }
    }

    protected function getRanMigrations(): array
    {
        return Capsule::table('migrations')->pluck('migration')->toArray();
    }

    protected function getMigrationFiles(): array
    {
        $files = glob($this->migrationsPath . '/*.php');
        sort($files);
        return $files ?: [];
    }

    protected function getNextBatch(): int
    {
        return (int) Capsule::table('migrations')->max('batch') + 1;
    }
}
