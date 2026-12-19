<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the legacy 301 redirects stored in the redirects table and keeps old
 * /wp-content/uploads/... media URLs working.
 */
class RedirectLegacy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        if (str_starts_with($path, '/wp-content/uploads/')) {
            $target = rtrim((string) config('app.url'), '/')
                .'/storage/uploads/'.ltrim(substr($path, strlen('/wp-content/uploads/')), '/');

            if ($request->getQueryString()) {
                $target .= '?'.$request->getQueryString();
            }

            return redirect()->away($target, 301);
        }

        $raw = '/'.trim($path, '/');
        $candidates = array_unique([
            $raw === '/' ? '/' : $raw.'/',
            $raw === '/' ? '/' : rawurldecode($raw).'/',
            $raw === '/' ? '/' : rawurlencode(rawurldecode($raw)).'/',
        ]);

        $redirect = Redirect::query()->whereIn('from_path', $candidates)->first();

        if (! $redirect) {
            return $next($request);
        }

        $target = rtrim((string) config('app.url'), '/').$redirect->to_path;

        if ($request->getQueryString()) {
            $target .= '?'.$request->getQueryString();
        }

        return redirect()->away($target, $redirect->status_code ?: 301);
    }
}
