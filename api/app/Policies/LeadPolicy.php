<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `leads.view_all` a user reaches only the leads they own. */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->checkPermissionTo('leads.view') && $lead->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->checkPermissionTo('leads.update') && $lead->isVisibleTo($user);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->checkPermissionTo('leads.delete') && $lead->isVisibleTo($user);
    }
}
