<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function view(User $user): bool
    {
        return $user->role === UserRole::Admin->value || $user->role === UserRole::Viewer->value;
    }

    public function viewAny(User $user): bool
    {
        return $this->view($user);
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function update(User $user, Department $department): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function delete(User $user, Department $department): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
