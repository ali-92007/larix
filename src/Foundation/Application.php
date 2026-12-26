<?php

namespace Larix\Foundation;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\CallableDispatcher;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\Contracts\CallableDispatcher as CallableDispatcherContract;
use Illuminate\Routing\Contracts\ControllerDispatcher as ControllerDispatcherContract;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use Larix\Foundation\Http\Kernel as HttpKernel;
use Larix\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpFoundation\Response;

class Application
{
    protected Container $container;
    protected string $basePath;
    protected bool $bootstrapped = false;
    protected ?Router $router = null;
    protected ?Capsule $database = null;
    protected ?HttpKernel $httpKernel = null;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = $basePath ? rtrim($basePath, DIRECTORY_SEPARATOR) : dirname(__DIR__, 2);
    }

    public function bootstrap(): static
    {
        if ($this->bootstrapped) {
            return $this;
        }

        $this->container = new Container;
        Container::setInstance($this->container);

        // Keep the existing global helper functions compatible during this stage.
        $GLOBALS['container'] = $this->container;
        $GLOBALS['larix'] = $this;

        Facade::setFacadeApplication($this->container);

        $this->registerCoreBindings();
        $this->loadConfiguration();
        $this->registerEvents();
        $this->registerDatabase();
        $this->registerCache();
        $this->registerQueue();
        $this->registerRouter();

        $this->bootstrapped = true;

        return $this;
    }

    protected function registerCoreBindings(): void
    {
        $this->container->instance(self::class, $this);
        $this->container->instance('app', $this);
        $this->container->instance('path.base', $this->basePath);
        $this->container->singleton(ExceptionHandler::class);

        $this->container->bind(CallableDispatcherContract::class, function ($container) {
            return new CallableDispatcher($container);
        });

        $this->container->bind(ControllerDispatcherContract::class, function ($container) {
            return new ControllerDispatcher($container);
        });
    }

    protected function loadConfiguration(): void
    {
        $config = new Repository;
        $configPath = $this->basePath('config');

        if (is_dir($configPath)) {
            foreach (glob($configPath . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
                $config->set(pathinfo($file, PATHINFO_FILENAME), require $file);
            }
        }

        $this->container->instance('config', $config);
        $this->container->instance(\Illuminate\Contracts\Config\Repository::class, $config);
    }

    protected function registerEvents(): void
    {
        $events = new Dispatcher($this->container);
        $this->container->instance('events', $events);
    }

    protected function registerDatabase(): void
    {
        $capsule = new Capsule($this->container);
        $default = config('databases.default', 'mysql');
        $connections = config('databases.connections', []);

        foreach ($connections as $name => $connection) {
            $capsule->addConnection($connection, $name);
        }

        $capsule->setEventDispatcher($this->container->make('events'));
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        $capsule->getDatabaseManager()->setDefaultConnection($default);

        $this->database = $capsule;
        $this->container->instance('db', $capsule);
        $this->container->instance('db.manager', $capsule->getDatabaseManager());
    }

    /**
     * Load optional cache support when it has been installed.
     */
    protected function registerCache(): void
    {
        $cacheBootstrap = $this->basePath('bootstrap/cache.php');

        if (is_file($cacheBootstrap)) {
            require $cacheBootstrap;
        }
    }

    /**
     * Load the optional queue bootstrap when Queue support is installed.
     */
    protected function registerQueue(): void
    {
        $queueBootstrap = $this->basePath('bootstrap/queue.php');

        if (is_file($queueBootstrap)) {
            require $queueBootstrap;
        }
    }

    protected function registerRouter(): void
    {
        $router = new Router($this->container->make('events'), $this->container);
        $this->router = $router;

        $this->container->instance('router', $router);
        $this->container->instance(Router::class, $router);

        $this->registerMiddleware();

        $routes = $this->basePath('routes/web.php');
        if (is_file($routes)) {
            require $routes;
        }
    }

    /**
     * Register a route middleware alias.
     */
    public function aliasMiddleware(string $name, string $middleware): static
    {
        $this->router()->aliasMiddleware($name, $middleware);

        return $this;
    }

    /**
     * Register a reusable route middleware group.
     *
     * @param array<int, string> $middleware
     */
    public function middlewareGroup(string $name, array $middleware): static
    {
        $this->router()->middlewareGroup($name, $middleware);

        return $this;
    }

    protected function registerMiddleware(): void
    {
        $aliases = config('middleware.aliases', []);
        foreach ($aliases as $name => $middleware) {
            $this->router->aliasMiddleware($name, $middleware);
        }

        $groups = config('middleware.groups', []);
        foreach ($groups as $name => $middleware) {
            $this->router->middlewareGroup($name, $middleware);
        }
    }

    public function handle(?Request $request = null): Response
    {
        $this->ensureBootstrapped();

        return $this->httpKernel()->handle($request);
    }

    public function run(): void
    {
        $request = Request::capture();
        $response = $this->handle($request);

        $response->send();
        $this->httpKernel()->terminate($request, $response);
    }

    public function httpKernel(): HttpKernel
    {
        $this->ensureBootstrapped();

        if ($this->httpKernel === null) {
            $this->httpKernel = new HttpKernel($this, $this->router, $this->container->make(ExceptionHandler::class));
            $this->container->instance(HttpKernel::class, $this->httpKernel);
        }

        return $this->httpKernel;
    }

    public function make(string $abstract, array $parameters = []): mixed
    {
        $this->ensureBootstrapped();

        return $this->container->make($abstract, $parameters);
    }

    public function getContainer(): Container
    {
        $this->ensureBootstrapped();

        return $this->container;
    }

    public function router(): Router
    {
        $this->ensureBootstrapped();

        return $this->router;
    }

    public function database(): ?Capsule
    {
        $this->ensureBootstrapped();

        return $this->database;
    }

    public function basePath(string $path = ''): string
    {
        return $path === ''
            ? $this->basePath
            : $this->basePath . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
    }

    protected function ensureBootstrapped(): void
    {
        if (!$this->bootstrapped) {
            $this->bootstrap();
        }
    }
}
