<?php

namespace Larix\Foundation\Exceptions;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler
{
    /**
     * Convert an exception into an HTTP response.
     */
    public function render(Request $request, Throwable $exception): Response
    {
        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse();
        }

        $status = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        $headers = $exception instanceof HttpExceptionInterface
            ? $exception->getHeaders()
            : [];

        $debug = filter_var(config('app.debug', env('APP_DEBUG', false)), FILTER_VALIDATE_BOOLEAN);
        $message = $this->getMessage($exception, $status, $debug);

        $this->report($exception);

        if ($request->expectsJson() || $request->is('api/*')) {
            $data = ['message' => $message];

            if ($debug) {
                $data['exception'] = $exception::class;
                $data['file'] = $exception->getFile();
                $data['line'] = $exception->getLine();
                $data['trace'] = $exception->getTrace();
            }

            return new JsonResponse($data, $status, $headers);
        }

        return new Response(
            htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $status,
            $headers + ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    protected function getMessage(Throwable $exception, int $status, bool $debug): string
    {
        if ($debug && $exception->getMessage() !== '') {
            return $exception->getMessage();
        }

        if ($status < 500 && $exception->getMessage() !== '') {
            return $exception->getMessage();
        }

        return Response::$statusTexts[$status] ?? 'Server Error';
    }

    protected function report(Throwable $exception): void
    {
        error_log(sprintf(
            "[Larix] %s: %s in %s:%d",
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        ));
    }
}
