<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    private const TTL_SECONDS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PATCH'], true)) {
            return $next($request);
        }

        $key = $request->header('X-Idempotency-Key');
        if (! $key) {
            return $next($request);
        }

        $cacheKey = $this->cacheKey($request, $key);

        if ($cached = Cache::get($cacheKey)) {
            return response(
                $cached['content'],
                $cached['status'],
                $cached['headers'],
            )->header('X-Idempotent-Replay', 'true');
        }

        $response = $next($request);

        Cache::put($cacheKey, [
            'status' => $response->getStatusCode(),
            'headers' => $this->serializableHeaders($response),
            'content' => $response->getContent(),
        ], self::TTL_SECONDS);

        return $response;
    }

    private function cacheKey(Request $request, string $key): string
    {
        return 'idempotency:'.sha1($request->method().'|'.$request->path().'|'.$key);
    }

    private function serializableHeaders(Response $response): array
    {
        return array_filter(
            $response->headers->all(),
            fn (string $name) => ! in_array(strtolower($name), ['date', 'set-cookie'], true),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
