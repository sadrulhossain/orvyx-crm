<?php

namespace App\Http\Resources\Api\V1;

use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmailLog */
class EmailLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email_template_id' => $this->email_template_id,
            'related_type' => $this->related_type,
            'related_id' => $this->related_id,
            'to_email' => $this->to_email,
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status,
            'error' => $this->error,
            'sent_at' => $this->sent_at,
            'owner_id' => $this->owner_id,
            'owner_name' => $this->owner?->name,
            'created_at' => $this->created_at,
        ];
    }
}
