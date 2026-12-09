<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `activities.view_all` a user reaches only the activities they own. */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('activities.view');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->checkPermissionTo('activities.view') && $activity->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('activities.create');
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->checkPermissionTo('activities.update') && $activity->isVisibleTo($user);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $user->checkPermissionTo('activities.delete') && $activity->isVisibleTo($user);
    }
}
