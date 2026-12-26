<?php

/**
 * Simple Migration Runner
 *
 * Usage:
 *   php database/migrate.php          # Run all pending migrations
 *   php database/migrate.php rollback # Rollback the last batch
 *   php database/migrate.php fresh    # Drop all tables and re-run migrations
 *   php database/migrate.php status   # Show migration status
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Load .env file (createUnsafeImmutable puts values into getenv(), $_ENV, $_SERVER)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $dotenv = Dotenv\Dotenv::createUnsafeImmutable(__DIR__ . '/../');
    $dotenv->load();
}

// Bootstrap
$container = require __DIR__ . '/../bootstrap/app.php';

use Illuminate\Database\Capsule\Manager as Capsule;

$command = $argv[1] ?? 'migrate';
$migrationsPath = __DIR__ . '/migrations';

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------

function createDatabaseIfNotExists(): void
{
    $connection = config('databases.default', 'mysql');
    $connections = config('databases.connections', []);
    $config = $connections[$connection] ?? null;

    if (!$config || $config['driver'] !== 'mysql') {
        return;
    }

    $database = $config['database'];
    $charset   = $config['charset']   ?? 'utf8mb4';
    $collation = $config['collation'] ?? 'utf8mb4_unicode_ci';

    try {
        $pdo = new PDO(
            "mysql:host={$config['host']};port={$config['port']}",
            $config['username'],
            $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $pdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET {$charset} COLLATE {$collation}"
        );

        echo "Database `{$database}` is ready.\n";
    } catch (PDOException $e) {
        echo "Could not create database: " . $e->getMessage() . "\n";
        exit(1);
    }
}

function ensureMigrationsTable(): void
{
    if (!Capsule::schema()->hasTable('migrations')) {
        Capsule::schema()->create('migrations', function ($table) {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        echo "Created migrations table.\n";
    }
}

function getRanMigrations(): array
{
    return Capsule::table('migrations')->pluck('migration')->toArray();
}

function getMigrationFiles(string $path): array
{
    $files = glob($path . '/*.php');
    sort($files);
    return $files;
}

function getNextBatch(): int
{
    return (int) Capsule::table('migrations')->max('batch') + 1;
}

// ---------------------------------------------------------------
// Commands
// ---------------------------------------------------------------

function runMigrate(string $migrationsPath): void
{
    ensureMigrationsTable();

    $ran  = getRanMigrations();
    $files = getMigrationFiles($migrationsPath);
    $batch = getNextBatch();
    $count = 0;

    foreach ($files as $file) {
        $name = basename($file, '.php');

        if (in_array($name, $ran)) {
            continue;
        }

        echo "Migrating: {$name}\n";

        $migration = require $file;

        if (is_object($migration) && method_exists($migration, 'up')) {
            $migration->up();
        }

        Capsule::table('migrations')->insert([
            'migration' => $name,
            'batch'     => $batch,
        ]);

        echo "Migrated:  {$name}\n";
        $count++;
    }

    if ($count === 0) {
        echo "Nothing to migrate.\n";
    } else {
        echo "\n{$count} migration(s) ran successfully.\n";
    }
}

function runRollback(string $migrationsPath): void
{
    ensureMigrationsTable();

    $lastBatch = (int) Capsule::table('migrations')->max('batch');

    if ($lastBatch === 0) {
        echo "Nothing to rollback.\n";
        return;
    }

    $migrations = Capsule::table('migrations')
        ->where('batch', $lastBatch)
        ->orderByDesc('id')
        ->pluck('migration')
        ->toArray();

    $count = 0;

    foreach ($migrations as $name) {
        $file = $migrationsPath . '/' . $name . '.php';

        if (!file_exists($file)) {
            echo "File not found, skipping: {$name}\n";
            continue;
        }

        echo "Rolling back: {$name}\n";

        $migration = require $file;

        if (is_object($migration) && method_exists($migration, 'down')) {
            $migration->down();
        }

        Capsule::table('migrations')->where('migration', $name)->delete();

        echo "Rolled back:  {$name}\n";
        $count++;
    }

    echo "\n{$count} migration(s) rolled back.\n";
}

function runFresh(string $migrationsPath): void
{
    echo "Dropping all tables...\n";

    $tables = Capsule::connection()->getDoctrineSchemaManager()->listTableNames();

    foreach ($tables as $table) {
        Capsule::schema()->dropIfExists($table);
        echo "Dropped: {$table}\n";
    }

    echo "\nRunning migrations...\n";
    runMigrate($migrationsPath);
}

function runStatus(string $migrationsPath): void
{
    ensureMigrationsTable();

    $ran   = getRanMigrations();
    $files = getMigrationFiles($migrationsPath);

    echo str_pad('Migration', 60) . "Status\n";
    echo str_repeat('-', 70) . "\n";

    foreach ($files as $file) {
        $name   = basename($file, '.php');
        $status = in_array($name, $ran) ? 'Ran' : 'Pending';
        echo str_pad($name, 60) . $status . "\n";
    }
}

// ---------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------

try {
    createDatabaseIfNotExists();

    match ($command) {
        'migrate'  => runMigrate($migrationsPath),
        'rollback' => runRollback($migrationsPath),
        'fresh'    => runFresh($migrationsPath),
        'status'   => runStatus($migrationsPath),
        default    => throw new InvalidArgumentException("Unknown command: {$command}. Available: migrate, rollback, fresh, status"),
    };
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
