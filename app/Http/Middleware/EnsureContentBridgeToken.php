<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the content bridge endpoints with the bearer token from
 * config/content_bridge.php.
 */
class EnsureContentBridgeToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('content_bridge.token');

        if ($expected === '') {
            return response()->json(['message' => 'The content bridge is not configured.'], 503);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Invalid bridge token.'], 401);
        }

        return $next($request);
    }
}
