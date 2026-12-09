<?php

namespace App\Http\Requests\Api\V1;

class UpdateEmailTemplateRequest extends StoreEmailTemplateRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('email_template')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
