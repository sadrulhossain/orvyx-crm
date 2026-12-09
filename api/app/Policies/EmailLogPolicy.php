<?php

namespace App\Policies;

use App\Models\EmailLog;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `email_logs.view_all` a user sees only the emails they sent. */
class EmailLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('email_logs.view');
    }

    public function view(User $user, EmailLog $log): bool
    {
        return $user->checkPermissionTo('email_logs.view') && $log->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('email_logs.create');
    }
}
