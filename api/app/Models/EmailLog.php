<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\RestrictedToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One manual send. `owner_id` is the sender; without `email_logs.view_all` people see only their own. */
#[Fillable(['email_template_id', 'related_type', 'related_id', 'to_email', 'subject', 'body', 'status', 'error', 'owner_id', 'sent_at'])]
class EmailLog extends Model
{
    use Auditable, RestrictedToOwner;

    /** The records an email can go to. */
    public const RELATED = ['contact' => Contact::class, 'lead' => Lead::class];

    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'related_id' => 'integer', 'sent_at' => 'datetime'];
    }
}
