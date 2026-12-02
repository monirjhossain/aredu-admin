<?php

namespace App\Support;

use App\Models\User;

/**
 * Role checks for website content (PostController types, categories, tags, ...).
 * Roles come from config/access.php. Scholarships keep their own list.
 */
final class ContentAccess
{
    public static function canManage(?User $user): bool
    {
        return self::hasRole($user, 'access.content_manage_role_ids');
    }

    public static function canView(?User $user): bool
    {
        return self::hasRole($user, 'access.content_view_role_ids');
    }

    /**
     * @param  bool  $write  true for create, edit, update, delete
     */
    public static function allows(?User $user, string $postType, bool $write): bool
    {
        if ($postType === ScholarshipAccess::POST_TYPE) {
            return ScholarshipAccess::allows($user);
        }

        if (!$write && in_array($postType, (array) config('access.content_view_types', []), true)) {
            return self::canView($user);
        }

        return self::canManage($user);
    }

    /**
     * Abort with 403 unless the user may use every given post type.
     * Pass the stored type, the URL type and the submitted type: any of them can differ.
     *
     * @param  string|null  ...$postTypes
     */
    public static function authorize(?User $user, bool $write, ...$postTypes): void
    {
        foreach (array_unique(array_filter($postTypes)) as $postType) {
            abort_unless(self::allows($user, (string) $postType, $write), 403, 'You do not have access to this content.');
        }
    }

    private static function hasRole(?User $user, string $configKey): bool
    {
        if (!$user) {
            return false;
        }

        return in_array((int) $user->role_id, array_map('intval', (array) config($configKey, [])), true);
    }
}
