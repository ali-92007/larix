<?php

namespace Larix\\Foundation\\Http;

use Illuminate\\Http\\Request;
use Illuminate\\Routing\\Router;
use Symfony\\Component\\HttpFoundation\\Response;
use Throwable;
use Larix\\Foundation\\Application;

class Kernel
{
    protected Application $app;
    protected Router $router;

    public function __construct(Application $app, Router $router)
    {
        $this->app = $app;
        $this->router = $router;
    }

    /**
     * Run the HTTP request through the application router.
     */
    public function handle(?Request $request = null): Response
    {
        $request ??= Request::capture();

        $container = $this->app->getContainer();
        $container->instance('request', $request);
        $container->instance(Request::class, $request);

        $events = $container->make('events');
        $events->dispatch('larix.request.received', [$request]);

        try {
            $response = $this->router->dispatch($request);
        } catch (Throwable $exception) {
            $events->dispatch('larix.request.exception', [$exception, $request]);
            throw $exception;
        }

        $events->dispatch('larix.request.handled', [$request, $response]);

        return $response;
    }

    /**
     * Run post-response hooks after the response has been sent.
     */
    public function terminate(Request $request, Response $response): void
    {
        $this->app->getContainer()
            ->make('events')
            ->dispatch('larix.request.terminated', [$request, $response]);
    }
}
