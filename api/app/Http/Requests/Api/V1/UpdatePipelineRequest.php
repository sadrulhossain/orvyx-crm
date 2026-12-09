<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

class UpdatePipelineRequest extends StorePipelineRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('pipeline')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            'name' => ['sometimes', ...$rules['name']],
            'is_default' => ['sometimes', ...$rules['is_default']],
            'stages' => ['sometimes', ...$rules['stages']],
            'stages.*.id' => ['integer', 'distinct', Rule::exists('stages', 'id')->where('pipeline_id', $this->route('pipeline')->id)],
            'stages.*.name' => $rules['stages.*.name'],
            'stages.*.probability' => $rules['stages.*.probability'],
        ];
    }
}
