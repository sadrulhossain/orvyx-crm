<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Pipeline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pipeline */
class PipelineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_default' => $this->is_default,
            'stages' => StageResource::collection($this->stages),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
