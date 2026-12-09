<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;

/** The {placeholders} an email template may use, and their values for a contact or lead. */
final class MergeFields
{
    public const NAMES = ['name', 'first_name', 'email', 'company', 'sender'];

    /** @return list<string> placeholders in the text that are not known merge fields */
    public static function unknown(string $text): array
    {
        preg_match_all('/\{(\w+)\}/', $text, $found);

        return array_values(array_diff(array_unique($found[1]), self::NAMES));
    }

    /** @return array<string, string> */
    public static function values(Contact|Lead $record, User $sender): array
    {
        $name = (string) $record->name;

        return [
            'name' => $name,
            'first_name' => explode(' ', trim($name))[0],
            'email' => (string) $record->email,
            'company' => $record instanceof Contact ? (string) $record->company?->name : (string) $record->company_name,
            'sender' => $sender->name,
        ];
    }

    /** @param  array<string, string>  $values */
    public static function render(string $text, array $values): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn (array $m) => $values[$m[1]] ?? $m[0], $text);
    }
}
