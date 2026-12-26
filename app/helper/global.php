<?php

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = dirname(__DIR__, 2);
        return $path ? $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : $base;
    }
}

if (!function_exists('config')) {
    /**
     * Get / set the specified configuration value.
     *
     * @param array|string|null $key
     * @param mixed $default
     * @return mixed
     */
    function config($key = null, $default = null)
    {
        global $container;

        // If container is not ready yet (during bootstrap), load config directly
        if (!$container || !$container->has('config')) {
            static $staticConfig = null;
            if ($staticConfig === null) {
                $staticConfig = require_once __DIR__ . '/../../bootstrap/config.php';
            }
            if ($staticConfig instanceof \Illuminate\Config\Repository) {
                return $key === null ? $staticConfig : $staticConfig->get($key, $default);
            }
            return $default;
        }

        /** @var \Illuminate\Config\Repository $config */
        $config = $container->make('config');

        if ($key === null) {
            return $config;
        }

        return $config->get($key, $default);
    }
}

if (!function_exists('env')) {
    /**
     * Gets the value of an environment variable.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function env($key, $default = null)
    {
        // getenv() is most reliable - works with putenv() and createUnsafeImmutable
        $value = getenv($key);

        if ($value === false) {
            // Fallback to superglobals
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? false;
        }

        if ($value === false) {
            return $default;
        }

        switch (strtolower((string) $value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
            case 'empty':
            case '(empty)':
                return '';
        }

        return $value;
    }
}

if (! function_exists('abort')) {
    /**
     * Throw an HTTP exception that will be rendered by the central exception handler.
     *
     * @param array<string, string|string[]> $headers
     */
    function abort(int $code, string $message = '', array $headers = []): never
    {
        if ($code < 400 || $code > 599) {
            throw new \\InvalidArgumentException('HTTP abort status code must be between 400 and 599.');
        }

        throw new \\Symfony\\Component\\HttpKernel\\Exception\\HttpException(
            $code,
            $message,
            null,
            $headers
        );
    }
}
