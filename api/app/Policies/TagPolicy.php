<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('tags.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('tags.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('tags.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('tags.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('tags.delete');
    }
}
