<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRoleConfig
{
    /**
     * Route middleware: role.config:<key> checks users.role_id against config/access.php[<key>].
     */
    public function handle(Request $request, Closure $next, string $key)
    {
        $user = $request->user();
        $allowed = (array) config('access.' . $key, []);

        abort_unless($user && in_array((int) $user->role_id, $allowed, true), 403, 'You do not have access to this section.');

        return $next($request);
    }
}
