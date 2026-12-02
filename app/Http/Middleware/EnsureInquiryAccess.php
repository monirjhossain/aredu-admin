<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureInquiryAccess
{
    /**
     * Inquiries hold applicant personal data: only roles in config/access.php (inquiry_role_ids).
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $allowed = (array) config('access.inquiry_role_ids', []);

        abort_unless($user && in_array((int) $user->role_id, $allowed, true), 403, 'You do not have access to inquiries.');

        return $next($request);
    }
}
