<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LimitApiPayloadSize
{
    private const SMALL_BODY_LIMIT = 64 * 1024;

    private const MULTIPART_LIMIT = 4 * 1024 * 1024;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*', 'auth/*')) {
            return $next($request);
        }
        if ($request->isMethodSafe() && ! $request->isJson() && ! $request->headers->has('Content-Length') && ! $request->headers->has('Transfer-Encoding')) {
            return $next($request);
        }

        $multipart = str_starts_with(strtolower((string) $request->header('Content-Type')), 'multipart/form-data');
        $limit = $multipart ? self::MULTIPART_LIMIT : self::SMALL_BODY_LIMIT;
        $oversized = (int) $request->server('CONTENT_LENGTH') > $limit;
        if (! $oversized && ! $multipart) {
            // Bound reads even when the server did not supply a Content-Length.
            $body = stream_get_contents($request->getContent(true), $limit + 1);
            $oversized = is_string($body) && strlen($body) > $limit;
        }

        if ($oversized) {
            return response()->json([
                'message' => 'This request is too large. Reduce the amount of data and try again.',
                'code' => 'payload_too_large',
            ], 413);
        }

        return $next($request);
    }
}
