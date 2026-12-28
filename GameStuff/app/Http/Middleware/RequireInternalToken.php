<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only our own services (the bots) may call these routes.
 */
class RequireInternalToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('services.internal.token');

        if ($token === '' || !hash_equals($token, (string) $request->header('X-Internal-Token'))) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
