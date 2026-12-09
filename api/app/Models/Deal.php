<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\RestrictedToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'pipeline_id', 'stage_id', 'company_id', 'contact_id', 'owner_id', 'amount', 'expected_close_date', 'status', 'lost_reason'])]
class Deal extends Model
{
    use Auditable, HasTags, RestrictedToOwner;

    public const STATUSES = ['open', 'won', 'lost'];

    protected $attributes = ['status' => 'open', 'amount' => 0];

    protected function casts(): array
    {
        return [
            'pipeline_id' => 'integer',
            'stage_id' => 'integer',
            'company_id' => 'integer',
            'contact_id' => 'integer',
            'owner_id' => 'integer',
            'amount' => 'decimal:2',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Deal $deal): void {
            if ($deal->isDirty('status')) {
                $deal->closed_at = $deal->status === 'open' ? null : now();
            }

            if ($deal->status !== 'lost') {
                $deal->lost_reason = null;
            }
        });
    }

    /** @return BelongsTo<Pipeline, $this> */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    /** @return BelongsTo<Stage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
