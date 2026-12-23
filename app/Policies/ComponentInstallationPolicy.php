<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ComponentInstallation;
use App\Models\User;

class ComponentInstallationPolicy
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

    public function update(User $user, ComponentInstallation $installation): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function delete(User $user, ComponentInstallation $installation): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function remove(User $user, ComponentInstallation $installation): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function move(User $user, ComponentInstallation $installation): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
