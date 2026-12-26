<?php

namespace Larix\Foundation\Http;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Larix\Foundation\Application;
use Larix\Foundation\Exceptions\Handler;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Kernel
{
    protected Application $app;
    protected Router $router;
    protected Handler $exceptionHandler;

    public function __construct(Application $app, Router $router, Handler $exceptionHandler)
    {
        $this->app = $app;
        $this->router = $router;
        $this->exceptionHandler = $exceptionHandler;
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
            $response = $this->exceptionHandler->render($request, $exception);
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
