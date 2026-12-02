<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who may manage which user account (users.role_id: 1 is the highest role, larger id = lower role).
 *
 *  - The module itself is limited to config('access.user_management_role_ids').
 *  - A user can only manage accounts with a LOWER role than their own (never themselves,
 *    never equal or higher roles). Own details go through My Profile.
 *  - "Global" roles (config('dashboard.all_branches_role_ids'), Super Admin and Admin) can manage
 *    users of every branch, everyone else only users of their own branch, and only Counselors.
 *  - Branch Manager (role 4) accounts are created with the branch, so they are never assignable here,
 *    but a global role may still edit / disable them.
 */
class UserAccess
{
    public const BRANCH_MANAGER_ROLE = 4;
    public const COUNSELOR_ROLE = 8;

    public static function canAccess(?User $actor): bool
    {
        return $actor !== null
            && in_array((int) $actor->role_id, (array) config('access.user_management_role_ids', []), true);
    }

    public static function isGlobal(User $actor): bool
    {
        return in_array((int) $actor->role_id, (array) config('dashboard.all_branches_role_ids', [1, 2]), true);
    }

    /** Role ids the actor may hand out when creating a user or changing a role. */
    public static function assignableRoleIds(User $actor): array
    {
        if (!static::canAccess($actor)) {
            return [];
        }

        $query = Role::query()
            ->where('id', '>', (int) $actor->role_id)
            ->where('id', '!=', static::BRANCH_MANAGER_ROLE);

        if (!static::isGlobal($actor)) {
            $query->where('id', static::COUNSELOR_ROLE);
        }

        return $query->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public static function assignableRoles(User $actor, ?User $target = null): Collection
    {
        $ids = static::assignableRoleIds($actor);
        if ($target && (int) $target->role_id === static::BRANCH_MANAGER_ROLE) {
            // a Branch Manager keeps that role (it is tied to the branch setup)
            $ids = [static::BRANCH_MANAGER_ROLE];
        } elseif ($target && $target->role_id && !in_array((int) $target->role_id, $ids, true)) {
            $ids[] = (int) $target->role_id;
        }

        return Role::whereIn('id', $ids)->orderBy('id')->get();
    }

    public static function assignableBranchIds(User $actor): array
    {
        if (!static::canAccess($actor)) {
            return [];
        }
        if (static::isGlobal($actor)) {
            return Branch::pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return $actor->branch ? [(int) $actor->branch] : [];
    }

    public static function assignableBranches(User $actor): Collection
    {
        return Branch::whereIn('id', static::assignableBranchIds($actor))->orderBy('id')->get();
    }

    /** Users the actor is allowed to see and manage in the list. */
    public static function scope(Builder $query, User $actor): Builder
    {
        if (!static::canAccess($actor)) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('users.id', '!=', $actor->id);

        if (static::isGlobal($actor)) {
            // role_id null / 0 = account without a role (nothing above it): only global roles manage those
            return $query->where(function (Builder $q) use ($actor) {
                $q->where('users.role_id', '>', (int) $actor->role_id)
                    ->orWhereNull('users.role_id')
                    ->orWhere('users.role_id', 0);
            });
        }

        return $query
            ->where('users.branch', (string) $actor->branch)
            ->whereIn('users.role_id', static::assignableRoleIds($actor));
    }

    public static function canManage(?User $actor, User $target): bool
    {
        if (!static::canAccess($actor) || (int) $actor->id === (int) $target->id) {
            return false;
        }

        return static::scope(User::query()->whereKey($target->getKey()), $actor)->exists();
    }

    /** Users offered in the "Related To" select (staff the new user reports to). */
    public static function relatableUsers(User $actor): Collection
    {
        $query = User::query()->with('role')->where('role_id', '<', 9)->where('role_id', '>', 0)->orderBy('id');

        if (!static::isGlobal($actor)) {
            $query->where('branch', (string) $actor->branch);
        }

        return $query->get(['id', 'name', 'role_id', 'branch']);
    }
}
