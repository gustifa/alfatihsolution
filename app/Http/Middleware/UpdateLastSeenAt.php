<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastSeenAt
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (! $user) {
            return $response;
        }

        $onlineKey = 'user-is-online-' . $user->id;
        $syncKey = 'user-last-seen-synced-' . $user->id;

        if (! Cache::has($onlineKey)) {
            Cache::put($onlineKey, true, now()->addMinutes(5));
        }

        if (! Cache::has($syncKey)) {
            $user->forceFill([
                'last_seen_at' => now(),
            ])->saveQuietly();

            Cache::put($syncKey, true, now()->addMinutes(5));
        }

        return $response;
    }
}