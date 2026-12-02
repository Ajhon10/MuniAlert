<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IgnoreLegacyRememberCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        // Sanctum can resolve the user before the route's device middleware runs.
        $request->cookies->remove(Auth::guard('web')->getRecallerName());

        return $next($request);
    }
}
