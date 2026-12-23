<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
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

    public function update(User $user, Employee $employee): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
