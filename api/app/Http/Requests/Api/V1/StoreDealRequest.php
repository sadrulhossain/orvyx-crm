<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Deal;
use App\Models\Pipeline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Deal::class) ?? false;
    }

    /** Without a pipeline the default one is used; without a stage, its first. */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('pipeline_id')) {
            $this->merge(['pipeline_id' => Pipeline::query()->where('is_default', true)->value('id')]);
        }

        $this->fillFirstStage();
    }

    protected function fillFirstStage(): void
    {
        if (! $this->filled('stage_id') && is_numeric($this->input('pipeline_id'))) {
            $this->merge(['stage_id' => Pipeline::query()->find((int) $this->input('pipeline_id'))?->stages()->value('id')]);
        }
    }

    protected function pipelineId(): int
    {
        return (int) $this->input('pipeline_id');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'pipeline_id' => ['required', 'integer', Rule::exists('pipelines', 'id')],
            'stage_id' => ['required', 'integer', Rule::exists('stages', 'id')->where('pipeline_id', $this->pipelineId())],
            'company_id' => ['nullable', 'integer', CrmRules::visible($this->user(), 'companies')],
            'contact_id' => ['nullable', 'integer', CrmRules::visible($this->user(), 'contacts')],
            'owner_id' => CrmRules::restrictedOwner($this->user(), 'deals'),
            'amount' => ['numeric', 'decimal:0,2', 'between:0,999999999999.99'],
            'expected_close_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['string', Rule::in(Deal::STATUSES)],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            ...CrmRules::tags(),
        ];
    }
}
