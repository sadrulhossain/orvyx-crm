<?php

namespace App\Policies;

use App\Models\Import;
use App\Models\User;

/** Superadmin is handled by Gate::before. An import is visible to the user who started it. */
class ImportPolicy
{
    public function view(User $user, Import $import): bool
    {
        return $import->user_id === $user->id;
    }
}
