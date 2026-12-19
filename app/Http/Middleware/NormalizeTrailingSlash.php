<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Canonical URLs always end with a trailing slash (/slug/). Requests without
 * the slash are permanently redirected so every URL has one canonical form.
 */
class NormalizeTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        if (in_array($path, ['/', '/search', '/search/suggestions'], true)) {
            return $next($request);
        }

        // The admin area uses conventional URLs without a trailing slash.
        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return $next($request);
        }

        if (! str_ends_with($path, '/') && ! str_contains(basename($path), '.')) {
            $query = $request->getQueryString();

            return redirect()->away(
                rtrim((string) config('app.url'), '/').$path.'/'.($query ? '?'.$query : ''),
                301
            );
        }

        return $next($request);
    }
}
