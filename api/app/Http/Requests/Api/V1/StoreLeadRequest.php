<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lead::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:100'],
            'status' => ['string', Rule::in(Lead::OPEN_STATUSES)],
            'score' => ['integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'owner_id' => CrmRules::restrictedOwner($this->user(), 'leads'),
            ...CrmRules::tags(),
        ];
    }
}
