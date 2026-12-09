<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;

/** The deal fields of a conversion. It also creates contacts and companies, so it needs those permissions too. */
class ConvertLeadRequest extends StoreDealRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->can('update', $this->route('lead'))
            && $user->can('create', Deal::class)
            && $user->can('create', Contact::class)
            && $user->can('create', Company::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            'title' => ['sometimes', ...$rules['title']],
            'pipeline_id' => $rules['pipeline_id'],
            'stage_id' => $rules['stage_id'],
            'amount' => ['sometimes', ...$rules['amount']],
            'expected_close_date' => $rules['expected_close_date'],
        ];
    }
}
