<?php

namespace Larix\Foundation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ThrottleRequests
{
    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decayMinutes = 1): Response
    {
        $maxAttempts = max(1, $maxAttempts);
        $decaySeconds = max(1, $decayMinutes) * 60;
        $now = time();
        $key = hash('sha256', $request->ip() . '|' . $request->path());
        $directory = function_exists('storage_path')
            ? storage_path('framework/ratelimit')
            : dirname(__DIR__, 4) . '/storage/framework/ratelimit';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return $this->unavailableResponse($request);
        }

        $file = $directory . DIRECTORY_SEPARATOR . $key . '.json';
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            return $this->unavailableResponse($request);
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return $this->unavailableResponse($request);
            }

            $contents = stream_get_contents($handle);
            $state = $contents !== false && $contents !== ''
                ? json_decode($contents, true)
                : null;

            if (!is_array($state) || ($state['expires_at'] ?? 0) <= $now) {
                $state = ['attempts' => 0, 'expires_at' => $now + $decaySeconds];
            }

            $state['attempts']++;
            $remaining = max(0, $maxAttempts - $state['attempts']);
            $retryAfter = max(1, $state['expires_at'] - $now);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($state));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        if ($state['attempts'] > $maxAttempts) {
            $response = $request->expectsJson()
                ? new JsonResponse(['message' => 'Too Many Requests'], Response::HTTP_TOO_MANY_REQUESTS)
                : new Response('Too Many Requests', Response::HTTP_TOO_MANY_REQUESTS);

            $response->headers->set('Retry-After', (string) $retryAfter);
            $response->headers->set('X-RateLimit-Limit', (string) $maxAttempts);
            $response->headers->set('X-RateLimit-Remaining', '0');

            return $response;
        }

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $response;
    }

    protected function unavailableResponse(Request $request): Response
    {
        return $request->expectsJson()
            ? new JsonResponse(['message' => 'Rate limiter is unavailable'], Response::HTTP_SERVICE_UNAVAILABLE)
            : new Response('Rate limiter is unavailable', Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
