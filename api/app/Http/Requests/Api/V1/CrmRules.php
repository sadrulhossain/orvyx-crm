<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Illuminate\Validation\Rule;

/** Rules shared by the CRM record requests. */
final class CrmRules
{
    /** @return array<string, mixed> */
    public static function tags(): array
    {
        return [
            'tags' => ['array', 'max:20'],
            'tags.*' => ['integer', 'distinct', Rule::exists('tags', 'id')],
        ];
    }

    /** Any active user may own a shared record (companies, contacts). */
    public static function owner(): mixed
    {
        return Rule::exists('users', 'id')->whereNull('suspended_at');
    }

    /**
     * Owner of a lead or deal: without `<module>.view_all` a user can only name themselves.
     *
     * @return list<mixed>
     */
    public static function restrictedOwner(User $user, string $module): array
    {
        return $user->can("{$module}.view_all") ? ['nullable', 'integer', self::owner()] : ['integer', Rule::in([$user->id])];
    }
}
