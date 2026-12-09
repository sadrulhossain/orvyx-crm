<?php

namespace App\Http\Requests\Api\V1;

class UpdateActivityRequest extends StoreActivityRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('activity')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
