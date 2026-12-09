<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Tag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tag::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', function (string $attribute, mixed $value, Closure $fail): void {
                $taken = Tag::query()
                    ->whereRaw('lower(name) = lower(?)', [$value])
                    ->when($this->route('tag') instanceof Tag, fn ($q) => $q->whereKeyNot($this->route('tag')->getKey()))
                    ->exists();

                if ($taken) {
                    $fail('A tag with this name already exists.');
                }
            }],
        ];
    }
}
