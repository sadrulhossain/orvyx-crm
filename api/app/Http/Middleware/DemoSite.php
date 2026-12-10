<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** On the demo site every response says "do not index". */
class DemoSite
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('demo.enabled')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
