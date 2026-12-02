<?php

namespace App\Support;

use App\Models\User;

/**
 * Who may manage scholarships in the admin (roles come from config/access.php).
 */
final class ScholarshipAccess
{
    public const POST_TYPE = 'scholarship';

    public static function allows(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array((int) $user->role_id, array_map('intval', (array) config('access.scholarship_role_ids', [])), true);
    }

    /**
     * Abort with 403 when any of the given post types is "scholarship"
     * and the current user is not allowed to manage scholarships.
     *
     * @param  string|null  ...$postTypes
     */
    public static function authorizeForTypes(?User $user, ...$postTypes): void
    {
        if (!in_array(self::POST_TYPE, $postTypes, true)) {
            return;
        }

        abort_unless(self::allows($user), 403, 'You do not have access to manage scholarships.');
    }
}
