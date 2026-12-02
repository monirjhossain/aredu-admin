<?php

namespace App\Http\Middleware;

use App\Support\ContentAccess;
use Closure;
use Illuminate\Http\Request;

class EnsureContentAccess
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(ContentAccess::canManage($request->user()), 403, 'You do not have access to this content.');

        return $next($request);
    }
}
