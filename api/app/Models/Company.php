<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\RestrictedToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'industry', 'website', 'email', 'phone', 'address', 'owner_id'])]
class Company extends Model
{
    use Auditable, HasTags, RestrictedToOwner;

    protected function casts(): array
    {
        return ['owner_id' => 'integer'];
    }
}
