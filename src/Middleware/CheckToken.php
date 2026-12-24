<?php

namespace Flobbos\LaravelSystemInfo\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('laravel-system-info.token');

        // Without a configured token nobody gets in, least of all a request that sends none.
        if ($token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
