<?php

namespace Alhadi\Commission\app\Console\Commands;

class MakeMigrationCommand
{
    public string $signature = 'make:migration';
    public string $description = 'Create a new migration file';

    public function handle(array $args = []): void
    {
        $name = $args[0] ?? null;

        if (!$name) {
            echo "  Error: Migration name is required.\n";
            echo "  Usage: php artisan make:migration create_users_table\n";
            exit(1);
        }

        $migrationsPath = base_path('database/migrations');

        if (!is_dir($migrationsPath)) {
            mkdir($migrationsPath, 0755, true);
        }

        $timestamp = date('Y_m_d_His');
        $fileName  = "{$timestamp}_{$name}.php";
        $filePath  = "{$migrationsPath}/{$fileName}";

        $stub = $this->getStub($name);

        file_put_contents($filePath, $stub);

        echo "  Created migration: {$fileName}\n";
    }

    protected function getStub(string $name): string
    {
        // Guess table name from migration name
        // e.g. create_users_table -> users
        //      add_email_to_users_table -> users
        $tableName = $this->guessTableName($name);

        return <<<PHP
<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

return new class {

    public function up(): void
    {
        Capsule::schema()->create('{$tableName}', function (Blueprint \$table) {
            \$table->id();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Capsule::schema()->dropIfExists('{$tableName}');
    }
};
PHP;
    }

    protected function guessTableName(string $name): string
    {
        // create_xxx_table -> xxx
        if (preg_match('/^create_(.+)_table$/', $name, $matches)) {
            return $matches[1];
        }

        // add_xxx_to_yyy_table -> yyy
        if (preg_match('/to_(.+)_table$/', $name, $matches)) {
            return $matches[1];
        }

        // fallback: use name as-is
        return $name;
    }
}
