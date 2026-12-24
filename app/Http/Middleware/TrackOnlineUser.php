<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackOnlineUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! $request->header('X-Livewire')) {
            $key = 'user-is-online-' . Auth::id();
            if (! Cache::has($key)) {
                Cache::put($key, true, now()->addMinutes(5));
            }
        }

        return $next($request);
    }
}