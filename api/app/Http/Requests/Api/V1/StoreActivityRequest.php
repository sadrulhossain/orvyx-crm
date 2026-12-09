<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Activity::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(Activity::TYPES)],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'related_type' => ['nullable', 'required_with:related_id', 'string', Rule::in(array_keys(Activity::RELATED))],
            'related_id' => ['nullable', 'required_with:related_type', 'integer'],
            'due_at' => ['nullable', 'date'],
            'completed' => ['boolean'],
            'owner_id' => CrmRules::restrictedOwner($this->user(), 'activities'),
        ];
    }

    /** The record must exist and be one the user may see: an activity cannot be a way into a lead that is not theirs. */
    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $class = Activity::RELATED[$this->input('related_type')] ?? null;

            if ($class === null || $validator->errors()->hasAny(['related_type', 'related_id']) || ! $this->filled('related_id')) {
                return;
            }

            $record = $class::query()->find($this->integer('related_id'));

            if ($record === null || ! Gate::forUser($this->user())->allows('view', $record)) {
                $validator->errors()->add('related_id', 'The selected record does not exist.');
            }
        }];
    }
}
