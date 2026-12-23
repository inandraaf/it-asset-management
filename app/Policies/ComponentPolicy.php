<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Component;
use App\Models\User;

class ComponentPolicy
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

    public function update(User $user, Component $component): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function delete(User $user, Component $component): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function restore(User $user, Component $component): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function forceDelete(User $user, Component $component): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
