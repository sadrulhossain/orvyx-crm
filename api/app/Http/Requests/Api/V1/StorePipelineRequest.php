<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Pipeline;
use Illuminate\Foundation\Http\FormRequest;

class StorePipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pipeline::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_default' => ['boolean'],
            'stages' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'stages.*.name' => ['required', 'string', 'max:100'],
            'stages.*.probability' => ['integer', 'between:0,100'],
        ];
    }
}
