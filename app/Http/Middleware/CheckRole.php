<?php

namespace App\Http\Middleware;

use Brian2694\Toastr\Facades\Toastr;
use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    /**
     * Allow the request only if the logged-in user has one of the given roles.
     *
     * Usage: ->middleware('role:admin') or ->middleware('role:admin,author')
     * Roles are matched against roles.slug.
     */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if ($user && $user->hasRole(...$roles)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        Toastr::error('You do not have permission to access this page.', 'Access Denied');

        return redirect()->route('dashboard');
    }
}
