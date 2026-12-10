<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/** Superadmin is handled by Gate::before. Without `companies.view_all` a user reaches only the companies they own. */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('companies.view');
    }

    public function view(User $user, Company $company): bool
    {
        return $user->checkPermissionTo('companies.view') && $company->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('companies.create');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->checkPermissionTo('companies.update') && $company->isVisibleTo($user);
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->checkPermissionTo('companies.delete') && $company->isVisibleTo($user);
    }
}
