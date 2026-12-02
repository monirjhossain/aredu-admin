<?php

namespace App\Http\Requests\User;

use App\Models\User;
use App\Support\UserAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    private ?User $targetUser = null;
    private bool $targetLoaded = false;

    /**
     * Only the user-management roles, and only for accounts they are allowed to manage.
     */
    public function authorize()
    {
        $actor = $this->user();
        if (!UserAccess::canAccess($actor)) {
            return false;
        }
        if ($this->isCreating()) {
            return true;
        }

        $target = $this->targetUser();

        return $target !== null && UserAccess::canManage($actor, $target);
    }

    public function rules()
    {
        $actor = $this->user();
        $target = $this->targetUser();
        $creating = $this->isCreating();

        $roleIds = UserAccess::assignableRoles($actor, $target)->pluck('id')->all();
        $branchIds = UserAccess::assignableBranchIds($actor);
        $relatedIds = UserAccess::relatableUsers($actor)->pluck('id')->all();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)],
            'mobile_no' => ['required', 'string', 'max:30', Rule::unique('users', 'mobile_no')->ignore($target?->id)],
            'password' => $creating
                ? ['required', 'string', 'min:8', 'max:255']
                : ['nullable', 'string', 'min:8', 'max:255'],
            'role_id' => ['required', Rule::in($roleIds)],
            'branch' => ['required', Rule::in($branchIds)],
            'related_to' => ['nullable', Rule::in($relatedIds)],
            'status' => ['nullable', Rule::in(['0', '1'])],
            'pro_pic' => ['nullable', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ];
    }

    public function messages()
    {
        return [
            'role_id.in' => 'You cannot assign this role.',
            'branch.in' => 'You cannot assign this branch.',
            'related_to.in' => 'Choose a user from the list.',
            'mobile_no.required' => 'The phone number is required.',
        ];
    }

    private function isCreating(): bool
    {
        return $this->isMethod('post');
    }

    private function targetUser(): ?User
    {
        if (!$this->targetLoaded) {
            $id = $this->route('user_management');
            $this->targetUser = $this->isCreating() || !$id ? null : User::find($id);
            $this->targetLoaded = true;
        }

        return $this->targetUser;
    }
}
