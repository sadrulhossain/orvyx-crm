<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('contacts.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('contacts.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('contacts.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('contacts.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('contacts.delete');
    }
}
