<?php

namespace App\Services;

use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Records page views that ended in a 404 so the admin can add redirects for
 * URLs that still get traffic. Requests are aggregated per path: repeat hits
 * increment a counter instead of adding rows.
 */
class NotFoundLogger
{
    /** Maximum stored path length (matches the redirects.from_path column). */
    protected const MAX_LENGTH = 255;

    /**
     * Prefixes that are only ever hit by bots, scanners or asset probes and
     * never represent a broken page link worth redirecting. Paths are stored
     * with a trailing slash, hence the trailing slash on every prefix.
     *
     * @var array<int, string>
     */
    protected const IGNORED_PREFIXES = [
        '/admin/',
        '/api/',
        '/wp-admin/',
        '/wp-includes/',
        '/wp-content/',
        '/wp-json/',
        '/wordpress/',
        '/xmlrpc',
        '/feed/',
        '/comments/feed/',
        '/cgi-bin/',
        '/phpmyadmin/',
        '/vendor/',
        '/storage/',
        '/.well-known/',
    ];

    public function record(Request $request): void
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return;
        }

        $path = Redirect::normalizePath($request->getPathInfo());

        if (strlen($path) > self::MAX_LENGTH || $this->shouldIgnore($path)) {
            return;
        }

        $now = now();
        $referrer = $this->referrer($request);

        $update = [
            'hits' => DB::raw('hits + 1'),
            'last_seen_at' => $now,
            'updated_at' => $now,
        ];

        // Keep the last known referrer when a later hit arrives without one.
        if ($referrer !== null) {
            $update['referrer'] = $referrer;
        }

        try {
            if (NotFoundLog::query()->where('path', $path)->update($update) > 0) {
                return;
            }

            try {
                NotFoundLog::query()->create([
                    'path' => $path,
                    'hits' => 1,
                    'referrer' => $referrer,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                ]);
            } catch (UniqueConstraintViolationException) {
                // A concurrent request inserted the same path first.
                NotFoundLog::query()->where('path', $path)->update($update);
            }
        } catch (Throwable) {
            // Logging a 404 must never turn it into a 500, e.g. when the
            // database is unavailable while the error page renders.
        }
    }

    /**
     * Files (favicon, images, .php probes), dotfiles and bot-only paths are
     * skipped so the admin report stays focused on real page URLs.
     */
    protected function shouldIgnore(string $path): bool
    {
        foreach (self::IGNORED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        $segments = explode('/', trim($path, '/'));

        foreach ($segments as $segment) {
            if (str_starts_with($segment, '.')) {
                return true;
            }
        }

        $last = (string) end($segments);

        return $last !== '' && str_contains($last, '.');
    }

    protected function referrer(Request $request): ?string
    {
        $referrer = trim((string) $request->headers->get('referer', ''));

        return $referrer === '' ? null : Str::limit($referrer, self::MAX_LENGTH, '');
    }
}
