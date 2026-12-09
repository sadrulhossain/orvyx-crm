<?php

namespace App\Policies;

use App\Models\Deal;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `deals.view_all` a user reaches only the deals they own. */
class DealPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('deals.view');
    }

    public function view(User $user, Deal $deal): bool
    {
        return $user->checkPermissionTo('deals.view') && $deal->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('deals.create');
    }

    public function update(User $user, Deal $deal): bool
    {
        return $user->checkPermissionTo('deals.update') && $deal->isVisibleTo($user);
    }

    public function delete(User $user, Deal $deal): bool
    {
        return $user->checkPermissionTo('deals.delete') && $deal->isVisibleTo($user);
    }
}
