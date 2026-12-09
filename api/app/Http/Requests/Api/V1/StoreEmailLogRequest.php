<?php

namespace App\Http\Requests\Api\V1;

use App\Models\EmailLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Sending an email: a template and the contact or lead it goes to. */
class StoreEmailLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EmailLog::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email_template_id' => ['required', 'integer', Rule::exists('email_templates', 'id')],
            'related_type' => ['required', 'string', Rule::in(array_keys(EmailLog::RELATED))],
            'related_id' => ['required', 'integer'],
        ];
    }

    /** The record must exist, be visible to the sender and have an email address. */
    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $class = EmailLog::RELATED[$this->input('related_type')] ?? null;

            if ($class === null || $validator->errors()->isNotEmpty()) {
                return;
            }

            $record = $class::query()->find($this->integer('related_id'));

            if ($record === null || ! Gate::forUser($this->user())->allows('view', $record)) {
                $validator->errors()->add('related_id', 'The selected record does not exist.');
            } elseif (blank($record->email)) {
                $validator->errors()->add('related_id', 'This record has no email address.');
            }
        }];
    }
}
