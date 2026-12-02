<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    /**
     * A disabled account (users.status = 0) loses its session on the next request.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && !$user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Your account is disabled.');
            }

            return redirect()->route('login')->withErrors(['email' => 'Your account is disabled. Please contact the administrator.']);
        }

        return $next($request);
    }
}
