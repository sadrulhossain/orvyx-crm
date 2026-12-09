<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\RestrictedToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property ?Carbon $due_at
 * @property ?Carbon $completed_at
 * @property ?Carbon $reminded_at
 */
#[Fillable(['type', 'subject', 'body', 'related_type', 'related_id', 'due_at', 'completed_at', 'owner_id'])]
class Activity extends Model
{
    use Auditable, RestrictedToOwner;

    public const TYPES = ['call', 'email', 'meeting', 'note', 'task'];

    /** @var array<string, class-string<Model>> the records an activity can hang on */
    public const RELATED = ['lead' => Lead::class, 'deal' => Deal::class, 'contact' => Contact::class, 'company' => Company::class];

    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'related_id' => 'integer', 'due_at' => 'datetime', 'completed_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /** The record this activity belongs to, or null. */
    public function related(): ?Model
    {
        $class = self::RELATED[$this->related_type] ?? null;

        return $class === null ? null : $class::query()->find($this->related_id);
    }
}
