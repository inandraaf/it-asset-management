<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AssetAssignment;
use App\Models\User;

class AssetAssignmentPolicy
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

    public function update(User $user, AssetAssignment $assignment): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function delete(User $user, AssetAssignment $assignment): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function return(User $user, AssetAssignment $assignment): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    public function transfer(User $user, AssetAssignment $assignment): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
