<?php

namespace Alhadi\Commission\app\Console;

use Alhadi\Commission\app\Console\Commands\InstallQueueCommand;
use Alhadi\Commission\app\Console\Commands\MakeMigrationCommand;
use Alhadi\Commission\app\Console\Commands\MigrateCommand;
use Alhadi\Commission\app\Console\Commands\ServeCommand;

class Kernel
{
    /**
     * Built-in commands (always registered).
     */
    protected array $commands = [
        MigrateCommand::class,
        MakeMigrationCommand::class,
        ServeCommand::class,
        InstallQueueCommand::class,
    ];

    /**
     * Registered command instances (signature => instance).
     */
    protected array $resolved = [];

    public function __construct()
    {
        // Register built-in commands
        foreach ($this->commands as $class) {
            $this->register(new $class);
        }

        // Load user-defined commands from routes/console.php
        $consolePath = base_path('routes/console.php');
        if (file_exists($consolePath)) {
            $kernel = $this;
            require $consolePath;
        }
    }

    /**
     * Register a command instance.
     */
    public function register(object $command): void
    {
        $this->resolved[$command->signature] = $command;
    }

    /**
     * Run the artisan command from $argv.
     */
    public function run(array $argv): void
    {
        $input   = $argv[1] ?? null;
        $args    = array_slice($argv, 2);

        if (!$input || in_array($input, ['--help', '-h', 'help', 'list'])) {
            $this->listCommands();
            return;
        }

        // Support "migrate:rollback", "migrate:fresh", "migrate:status"
        // as well as "migrate rollback" (two separate args)
        $command = $this->resolveCommand($input, $args);

        if (!$command) {
            echo "\n  \033[31mCommand not found:\033[0m {$input}\n\n";
            $this->listCommands();
            exit(1);
        }

        echo "\n";
        $command['instance']->handle($command['args']);
        echo "\n";
    }

    protected function resolveCommand(string $input, array $args): ?array
    {
        // Direct match: "migrate", "make:migration"
        if (isset($this->resolved[$input])) {
            return ['instance' => $this->resolved[$input], 'args' => $args];
        }

        // Colon sub-command: "migrate:rollback" -> command=migrate, args=[rollback, ...]
        if (str_contains($input, ':') === false) {
            // Try passing first arg as sub-command for "migrate rollback" style
            if (!empty($args) && isset($this->resolved[$input])) {
                return ['instance' => $this->resolved[$input], 'args' => $args];
            }
        }

        // "migrate:rollback" -> find "migrate" command, inject "rollback" as first arg
        [$base] = explode(':', $input, 2);
        $sub    = substr($input, strlen($base) + 1);

        if (isset($this->resolved[$base])) {
            return ['instance' => $this->resolved[$base], 'args' => array_merge([$sub], $args)];
        }

        return null;
    }

    protected function listCommands(): void
    {
        echo "\n  \033[33mAvailable commands:\033[0m\n\n";

        foreach ($this->resolved as $signature => $command) {
            echo "  \033[32m" . str_pad($signature, 30) . "\033[0m" . ($command->description ?? '') . "\n";
        }

        echo "\n";
    }
}
