<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Duplicate detection for contacts and companies: two records match when they share an email
 * (case-insensitive) or a phone number (digits only, the last 10 digits, so +880 and 0 prefixes agree).
 */
final class Duplicates
{
    public static function emailKey(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }

    public static function phoneKey(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) >= 7 ? substr($digits, -10) : null;
    }

    /** The first record of `$model` that shares the email or phone, or null. */
    public static function find(string $model, ?string $email, ?string $phone): ?Model
    {
        $emailKey = self::emailKey($email);
        $phoneKey = self::phoneKey($phone);
        $query = $model::query()->where(function ($q) use ($emailKey, $phoneKey): void {
            if ($emailKey !== null) {
                $q->orWhereRaw('lower(email) = ?', [$emailKey]);
            }

            if ($phoneKey !== null) {
                $q->orWhereRaw("right(regexp_replace(phone, '\\D', '', 'g'), 10) = ?", [$phoneKey]);
            }
        });

        return $emailKey === null && $phoneKey === null ? null : $query->orderBy('id')->first();
    }

    /**
     * Groups of two or more records that match each other, directly or through a third.
     *
     * @param  class-string<Contact|Company>  $model
     * @return list<list<array{id: int, name: string, email: ?string, phone: ?string}>>
     */
    public static function groups(string $model, User $user): array
    {
        $rows = $model::query()->visibleTo($user)->toBase()->select('id', 'name', 'email', 'phone')->orderBy('id')->get();
        $parent = [];
        $find = function (int $id) use (&$parent, &$find): int {
            $parent[$id] ??= $id;

            return $parent[$id] === $id ? $id : $parent[$id] = $find($parent[$id]);
        };
        $seen = [];

        foreach ($rows as $row) {
            $find($row->id);

            foreach (['e:'.self::emailKey($row->email), 'p:'.self::phoneKey($row->phone)] as $key) {
                if (strlen($key) === 2) {
                    continue;
                }

                if (isset($seen[$key])) {
                    $parent[$find($row->id)] = $find($seen[$key]);
                } else {
                    $seen[$key] = $row->id;
                }
            }
        }

        $groups = [];

        foreach ($rows as $row) {
            $groups[$find($row->id)][] = ['id' => $row->id, 'name' => $row->name, 'email' => $row->email, 'phone' => $row->phone];
        }

        return array_values(array_filter($groups, fn (array $group) => count($group) > 1));
    }
}
