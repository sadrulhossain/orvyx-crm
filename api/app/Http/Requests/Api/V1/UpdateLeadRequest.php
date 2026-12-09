<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Lead;

class UpdateLeadRequest extends StoreLeadRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('lead')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());

        // A converted lead keeps its status.
        if ($this->route('lead')->status === Lead::CONVERTED) {
            $rules['status'] = ['prohibited'];
        }

        return $rules;
    }
}
