<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class EmailTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('email_templates.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('email_templates.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('email_templates.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('email_templates.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('email_templates.delete');
    }
}
