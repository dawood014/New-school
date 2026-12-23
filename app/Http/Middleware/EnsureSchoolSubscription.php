<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->hasRole('super_admin') || ! $user->school_id) {
            return $next($request);
        }

        if ($request->routeIs('profile', 'profile.update', 'logout', 'support.*')) {
            return $next($request);
        }

        $school = School::query()->with('currentSubscription')->find($user->school_id);
        if (! $school || $school->status !== 'active') {
            abort(403, 'This school account is not active.');
        }

        if (! $school->currentSubscription?->isUsable()) {
            abort(403, 'The school subscription has expired. Contact the platform administrator.');
        }

        return $next($request);
    }
}
