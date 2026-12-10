<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `contacts.view_all` a user reaches only the contacts they own. */
class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->checkPermissionTo('contacts.view') && $contact->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('contacts.create');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->checkPermissionTo('contacts.update') && $contact->isVisibleTo($user);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->checkPermissionTo('contacts.delete') && $contact->isVisibleTo($user);
    }
}
