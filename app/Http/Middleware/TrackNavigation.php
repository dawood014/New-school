<?php

namespace App\Http\Middleware;

use App\Support\Navigation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackNavigation
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Navigation::shouldTrack($request)) {
            Navigation::remember($request);
        }

        return $next($request);
    }
}
