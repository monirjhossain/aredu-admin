<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\UserAccess;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * User management. Route access is limited by role.config:user_management_role_ids and every
 * account action is checked with UserAccess (lower roles only, own branch for non-global roles).
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $actor = Auth::user();
        $hasStatus = $this->hasStatusColumn();

        $query = UserAccess::scope(User::query()->with(['role', 'branchInfo']), $actor);

        if (($search = trim((string) $request->query('q'))) !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.mobile_no', 'like', $like)
                    ->orWhere('users.username', 'like', $like);
            });
        }
        if ($request->filled('role_id')) {
            $query->where('users.role_id', (int) $request->query('role_id'));
        }
        if ($request->filled('branch') && UserAccess::isGlobal($actor)) {
            $query->where('users.branch', (string) $request->query('branch'));
        }
        if ($hasStatus && in_array($request->query('status'), ['0', '1'], true)) {
            $query->where('users.status', (int) $request->query('status'));
        }

        $data['users'] = $query->orderByDesc('users.id')->paginate(20)->withQueryString();
        $data['roles'] = Role::where('id', '>', (int) $actor->role_id)->orderBy('id')->get();
        $data['branches'] = UserAccess::isGlobal($actor) ? UserAccess::assignableBranches($actor) : collect();
        $data['hasStatus'] = $hasStatus;
        $data['filters'] = $request->only(['q', 'role_id', 'branch', 'status']);
        $data['page_title'] = 'User List';

        return view('user.index')->with($data);
    }

    public function create()
    {
        $actor = Auth::user();

        $data['user'] = null;
        $data['roles'] = UserAccess::assignableRoles($actor);
        $data['users'] = UserAccess::relatableUsers($actor);
        $data['branches'] = UserAccess::assignableBranches($actor);
        $data['hasStatus'] = $this->hasStatusColumn();
        $data['page_title'] = 'Add New User';

        return view('user.add')->with($data);
    }

    public function store(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            $user = new User();
            $user->name = $request->input('name');
            $user->email = $request->input('email');
            $user->mobile_no = $request->input('mobile_no');
            $user->password = $request->input('password'); // hashed by the model mutator
            $user->role_id = (int) $request->input('role_id');
            $user->branch = (string) $request->input('branch');
            $user->related_to = $request->filled('related_to') ? (int) $request->input('related_to') : Auth::id();
            $user->save();

            $this->storeProfilePicture($request, $user);

            DB::commit();

            return redirect()->route('user-management.index')->with('success', 'Successfully Added');
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return redirect()->back()->withInput($request->except('password'))->with('error', 'Operation Failed.');
        }
    }

    public function show($id)
    {
        $user = $this->managedUser($id);

        $data['userManagement'] = $user->load(['role', 'branchInfo']);
        $data['hasStatus'] = $this->hasStatusColumn();
        $data['page_title'] = 'User Details';

        return view('user.show')->with($data);
    }

    public function edit($id)
    {
        $actor = Auth::user();
        $user = $this->managedUser($id);

        $data['user'] = $user;
        $data['roles'] = UserAccess::assignableRoles($actor, $user);
        $data['users'] = UserAccess::relatableUsers($actor)->where('id', '!=', $user->id)->values();
        $data['branches'] = UserAccess::assignableBranches($actor);
        $data['hasStatus'] = $this->hasStatusColumn();
        $data['page_title'] = 'Edit User';

        return view('user.edit')->with($data);
    }

    public function update(UserRequest $request, $id)
    {
        $user = $this->managedUser($id);

        DB::beginTransaction();
        try {
            $user->name = $request->input('name');
            $user->email = $request->input('email');
            $user->mobile_no = $request->input('mobile_no');
            $user->role_id = (int) $request->input('role_id');
            $user->branch = (string) $request->input('branch');
            $user->related_to = $request->filled('related_to') ? (int) $request->input('related_to') : $user->related_to;

            // blank password = keep the current one
            if ($request->filled('password')) {
                $user->password = $request->input('password');
            }

            $deactivated = false;
            if ($this->hasStatusColumn() && in_array($request->input('status'), ['0', '1'], true)) {
                $deactivated = $user->isActive() && $request->input('status') === '0';
                $user->status = (int) $request->input('status');
            }

            $user->save();
            $this->storeProfilePicture($request, $user);

            DB::commit();

            if ($deactivated) {
                $this->revokeTokens($user);
            }

            return redirect()->route('user-management.index')->with('success', 'Successfully Updated');
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return redirect()->back()->withInput($request->except('password'))->with('error', 'Operation Failed.');
        }
    }

    /** Enable / disable an account without deleting it. */
    public function toggleStatus($id)
    {
        $user = $this->managedUser($id);

        if (!$this->hasStatusColumn()) {
            return redirect()->back()->with('error', 'Run the database migrations first (users.status is missing).');
        }

        $user->status = $user->isActive() ? 0 : 1;
        $user->save();

        if (!$user->isActive()) {
            $this->revokeTokens($user);
        }

        return redirect()->back()->with('success', $user->isActive() ? 'User enabled.' : 'User disabled. They can no longer log in.');
    }

    public function destroy(Request $request, $id)
    {
        $user = $this->managedUser($id);

        try {
            $this->revokeTokens($user);
            $user->delete();
        } catch (QueryException $e) {
            report($e);

            return redirect()->route('user-management.index')
                ->with('error', 'This user has linked records (students, files, messages...) and cannot be deleted. Disable the account instead.');
        }

        return redirect()->route('user-management.index')->with('success', 'Deleted successfully');
    }

    /** Find the user and make sure the logged-in user may manage it (403 otherwise). */
    private function managedUser($id): User
    {
        $user = User::findOrFail($id);
        abort_unless(UserAccess::canManage(Auth::user(), $user), 403, 'You cannot manage this user.');

        return $user;
    }

    private function storeProfilePicture(Request $request, User $user): void
    {
        if (!$request->hasFile('pro_pic')) {
            return;
        }

        $profilePic = $user->id . '_' . time() . '.' . $request->file('pro_pic')->extension();
        $request->file('pro_pic')->move(public_path('uploads/profile'), $profilePic);
        $user->profile_pic = $profilePic;
        $user->save();
    }

    private function revokeTokens(User $user): void
    {
        try {
            $user->tokens()->update(['revoked' => true]);
        } catch (\Throwable $e) {
            // Passport tables may be absent on a fresh install; nothing to revoke then
        }
    }

    private function hasStatusColumn(): bool
    {
        static $has = null;

        return $has ??= Schema::hasColumn('users', 'status');
    }
}
