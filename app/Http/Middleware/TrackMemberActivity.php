<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the `last_seen_at` column fresh for signed-in accounts so the admin
 * panel can show when members were last active. Writes are throttled to one
 * per user every five minutes.
 */
class TrackMemberActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if ($user instanceof User && Cache::add('member-last-seen:'.$user->getKey(), true, now()->addMinutes(5))) {
            $now = now();

            User::query()->toBase()->where('id', $user->getKey())->update(['last_seen_at' => $now]);
            $user->last_seen_at = $now;
        }

        return $response;
    }
}
