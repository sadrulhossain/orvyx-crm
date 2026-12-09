<?php

namespace App\Http\Requests\Api\V1;

use App\Models\EmailTemplate;
use App\Support\MergeFields;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmailTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EmailTemplate::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $known = function (string $attribute, mixed $value, Closure $fail): void {
            $unknown = MergeFields::unknown((string) $value);

            if ($unknown !== []) {
                $fail('Unknown merge field: {'.implode('}, {', $unknown).'}. Use '.implode(', ', array_map(fn (string $n) => "{{$n}}", MergeFields::NAMES)).'.');
            }
        };

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('email_templates', 'name')->ignore($this->route('email_template'))],
            'subject' => ['required', 'string', 'max:255', $known],
            'body' => ['required', 'string', 'max:10000', $known],
        ];
    }
}
