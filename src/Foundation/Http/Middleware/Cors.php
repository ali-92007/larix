<?php

namespace Larix\Foundation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cors
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedOrigins = config('cors.allowed_origins', ['*']);
        $origin = $request->headers->get('Origin');
        $allowedOrigin = in_array('*', $allowedOrigins, true)
            ? '*'
            : ($origin && in_array($origin, $allowedOrigins, true) ? $origin : null);

        if ($request->isMethod('OPTIONS') && $request->headers->has('Access-Control-Request-Method')) {
            $response = new Response('', Response::HTTP_NO_CONTENT);
        } else {
            $response = $next($request);
        }

        if ($allowedOrigin !== null) {
            $response->headers->set('Access-Control-Allow-Origin', $allowedOrigin);

            if ($allowedOrigin !== '*') {
                $response->headers->set('Vary', 'Origin');
            }

            $response->headers->set(
                'Access-Control-Allow-Methods',
                implode(', ', config('cors.allowed_methods', ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']))
            );
            $response->headers->set(
                'Access-Control-Allow-Headers',
                implode(', ', config('cors.allowed_headers', ['Content-Type', 'Authorization', 'X-Requested-With']))
            );

            $maxAge = (int) config('cors.max_age', 0);
            if ($maxAge > 0) {
                $response->headers->set('Access-Control-Max-Age', (string) $maxAge);
            }

            if (config('cors.supports_credentials', false)) {
                // Browsers reject wildcard origins when credentials are enabled.
                if ($allowedOrigin !== '*') {
                    $response->headers->set('Access-Control-Allow-Credentials', 'true');
                }
            }
        }

        return $response;
    }
}
