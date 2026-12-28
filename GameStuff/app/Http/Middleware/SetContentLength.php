<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetContentLength
{
    /**
     * Without a length, browsers wait until PHP is done: also for the work that runs after the response.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $length = strlen((string) $response->getContent()); // streamed files have no content here

        if ($length > 0) {
            $response->headers->set('Content-Length', $length);
        }

        return $response;
    }
}
