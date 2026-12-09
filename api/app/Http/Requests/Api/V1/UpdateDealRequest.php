<?php

namespace App\Http\Requests\Api\V1;

class UpdateDealRequest extends StoreDealRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('deal')) ?? false;
    }

    /** Moving to another pipeline without naming a stage lands on its first stage. */
    protected function prepareForValidation(): void
    {
        if ($this->filled('pipeline_id') && $this->pipelineId() !== $this->route('deal')->pipeline_id) {
            $this->fillFirstStage();
        }
    }

    protected function pipelineId(): int
    {
        return (int) $this->input('pipeline_id', $this->route('deal')->pipeline_id);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());

        // A new pipeline always needs a stage of that pipeline.
        if ($this->pipelineId() !== $this->route('deal')->pipeline_id) {
            $rules['stage_id'] = array_values(array_diff_key($rules['stage_id'], [0 => true]));
        }

        return $rules;
    }
}
