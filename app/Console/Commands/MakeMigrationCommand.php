<?php

namespace App\\Console\\Commands;

class MakeMigrationCommand
{
    public string $signature = 'make:migration';
    public string $description = 'Create a new migration file';

    public function handle(array $args = []): void
    {
        $name = $args[0] ?? null;

        if (!is_string($name) || !preg_match('/\\A[a-z][a-z0-9_]{0,127}\\z/iD', $name)) {
            echo "  Error: Migration name must start with a letter and contain only letters, numbers, and underscores (max 128 characters).\\n";
            echo "  Usage: php artisan make:migration create_users_table\\n";
            exit(1);
        }

        $migrationsPath = base_path('database/migrations');

        if (!is_dir($migrationsPath) && !mkdir($migrationsPath, 0755, true) && !is_dir($migrationsPath)) {
            echo "  Error: Unable to create migrations directory.\\n";
            exit(1);
        }

        $timestamp = date('Y_m_d_His');
        $fileName = "{$timestamp}_{$name}.php";
        $filePath = $migrationsPath . DIRECTORY_SEPARATOR . $fileName;

        if (is_file($filePath)) {
            echo "  Error: Migration file already exists: {$fileName}\\n";
            exit(1);
        }

        $stub = $this->getStub($name);

        if (file_put_contents($filePath, $stub, LOCK_EX) === false) {
            echo "  Error: Unable to write migration file.\\n";
            exit(1);
        }

        echo "  Created migration: {$fileName}\\n";
    }

    protected function getStub(string $name): string
    {
        $tableName = $this->guessTableName($name);
        $tableLiteral = var_export($tableName, true);

        return <<<PHP
<?php

use Illuminate\\Database\\Capsule\\Manager as Capsule;
use Illuminate\\Database\\Schema\\Blueprint;

return new class {

    public function up(): void
    {
        Capsule::schema()->create({$tableLiteral}, function (Blueprint \\$table) {
            \\$table->id();
            \\$table->timestamps();
        });
    }

    public function down(): void
    {
        Capsule::schema()->dropIfExists({$tableLiteral});
    }
};
PHP;
    }

    protected function guessTableName(string $name): string
    {
        if (preg_match('/^create_(.+)_table$/', $name, $matches)) {
            return $matches[1];
        }

        if (preg_match('/to_(.+)_table$/', $name, $matches)) {
            return $matches[1];
        }

        return $name;
    }
}
