<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('companies.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('companies.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('companies.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('companies.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('companies.delete');
    }
}
