<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\RestrictedToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'phone', 'company_name', 'source', 'status', 'score', 'notes', 'owner_id'])]
class Lead extends Model
{
    use Auditable, HasTags, RestrictedToOwner;

    /** Statuses a person can set; `converted` is set only by converting the lead. */
    public const OPEN_STATUSES = ['new', 'contacted', 'qualified', 'unqualified'];

    public const CONVERTED = 'converted';

    protected $attributes = ['status' => 'new', 'score' => 0];

    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'score' => 'integer', 'contact_id' => 'integer', 'deal_id' => 'integer', 'converted_at' => 'datetime'];
    }
}
