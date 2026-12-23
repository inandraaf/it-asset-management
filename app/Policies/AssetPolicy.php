<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    /**
     * Viewer boleh melihat semua aset.
     */
    public function view(User $user): bool
    {
        return $user->role === UserRole::Admin->value || $user->role === UserRole::Viewer->value;
    }

    /**
     * Viewer boleh melihat detail aset.
     */
    public function viewAny(User $user): bool
    {
        return $this->view($user);
    }

    /**
     * Hanya Admin IT yang boleh membuat aset baru.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    /**
     * Hanya Admin IT yang boleh mengupdate aset.
     */
    public function update(User $user, Asset $asset): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    /**
     * Hanya Admin IT yang boleh menghapus (soft delete) aset.
     */
    public function delete(User $user, Asset $asset): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    /**
     * Hanya Admin IT yang boleh restore aset yang dihapus.
     */
    public function restore(User $user, Asset $asset): bool
    {
        return $user->role === UserRole::Admin->value;
    }

    /**
     * Hanya Admin IT yang boleh force delete aset.
     */
    public function forceDelete(User $user, Asset $asset): bool
    {
        return $user->role === UserRole::Admin->value;
    }
}
