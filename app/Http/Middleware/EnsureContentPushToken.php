<?php

namespace App\Http\Middleware;

use App\Support\ContentPush;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the content push endpoints with the bearer token from
 * config/push.php (or the `push.token` site setting).
 */
class EnsureContentPushToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = ContentPush::token();

        if ($expected === '') {
            return response()->json(['message' => 'The content push endpoint is not configured.'], 503);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Invalid push token.'], 401);
        }

        return $next($request);
    }
}
