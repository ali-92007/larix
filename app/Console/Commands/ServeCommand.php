<?php

namespace Alhadi\Commission\app\Console\Commands;

class ServeCommand
{
    public string $signature   = 'serve';
    public string $description = 'Start the PHP development server';

    public function handle(array $args = []): void
    {
        $host = $this->getOption($args, '--host', env('APP_HOST', '127.0.0.1'));
        $port = $this->getOption($args, '--port', env('APP_PORT', '8000'));

        $documentRoot = base_path('public');

        echo "  \033[32mStarting server:\033[0m http://{$host}:{$port}\n";
        echo "  Document root: {$documentRoot}\n";
        echo "  Press Ctrl+C to stop.\n\n";

        passthru(sprintf(
            'php -S %s:%s -t %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($documentRoot)
        ));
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
