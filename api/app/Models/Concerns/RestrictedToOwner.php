<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Records a user sees only when they own them, unless they hold `<table>.view_all`.
 * Lists use the `visibleTo` scope; policies use isVisibleTo().
 */
trait RestrictedToOwner
{
    use HasOwner;

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->can($this->getTable().'.view_all')) {
            $query->where($this->qualifyColumn('owner_id'), $user->id);
        }
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->owner_id === $user->id || $user->can($this->getTable().'.view_all');
    }
}
