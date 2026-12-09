<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class PipelinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('pipelines.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('pipelines.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('pipelines.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('pipelines.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('pipelines.delete');
    }
}
