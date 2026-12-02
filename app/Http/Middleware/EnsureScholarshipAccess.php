<?php

namespace App\Http\Middleware;

use App\Support\ScholarshipAccess;
use Closure;
use Illuminate\Http\Request;

class EnsureScholarshipAccess
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(ScholarshipAccess::allows($request->user()), 403, 'You do not have access to manage scholarships.');

        return $next($request);
    }
}
