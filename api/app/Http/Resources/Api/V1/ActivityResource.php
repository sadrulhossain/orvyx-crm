<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Activity */
class ActivityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'subject' => $this->subject,
            'body' => $this->body,
            'related_type' => $this->related_type,
            'related_id' => $this->related_id,
            'due_at' => $this->due_at,
            'completed_at' => $this->completed_at,
            'completed' => $this->completed_at !== null,
            'overdue' => $this->completed_at === null && $this->due_at !== null && $this->due_at->isPast(),
            'owner_id' => $this->owner_id,
            'owner_name' => $this->owner?->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
