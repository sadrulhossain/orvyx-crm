<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Deal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Deal */
class DealResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'stage_name' => $this->stage?->name,
            'company_id' => $this->company_id,
            'company_name' => $this->company?->name,
            'contact_id' => $this->contact_id,
            'contact_name' => $this->contact?->name,
            /** In BDT, two decimals. */
            'amount' => $this->amount,
            'expected_close_date' => $this->expected_close_date === null ? null : Carbon::parse($this->expected_close_date)->toDateString(),
            'status' => $this->status,
            'lost_reason' => $this->lost_reason,
            'closed_at' => $this->closed_at,
            'owner_id' => $this->owner_id,
            'owner_name' => $this->owner?->name,
            'tags' => TagResource::collection($this->tags),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
