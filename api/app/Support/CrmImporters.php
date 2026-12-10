<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use Closure;

/**
 * Column rules and the row writer for each CSV import type. A writer returns false for a row that
 * duplicates a record already stored (same email or phone, see Duplicates); that row is skipped, not an error.
 */
final class CrmImporters
{
    /** @return array<string, list<mixed>> column => rules */
    public static function rules(string $type): array
    {
        return match ($type) {
            'companies' => [
                'name' => ['required', 'string', 'max:255'],
                'industry' => ['nullable', 'string', 'max:255'],
                'website' => ['nullable', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string', 'max:2000'],
            ],
            'contacts' => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'job_title' => ['nullable', 'string', 'max:255'],
                'company' => ['nullable', 'string', 'max:255'],
            ],
            default => [
                'title' => ['required', 'string', 'max:255'],
                'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'stage' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', 'in:open,won,lost'],
                'expected_close_date' => ['nullable', 'date_format:Y-m-d'],
                'company' => ['nullable', 'string', 'max:255'],
                'contact_email' => ['nullable', 'email', 'max:255'],
            ],
        };
    }

    /** @return Closure(array<string, mixed>): mixed */
    public static function writer(string $type, int $ownerId): Closure
    {
        return match ($type) {
            'companies' => function (array $row) use ($ownerId) {
                if (Duplicates::find(Company::class, $row['email'], $row['phone']) !== null) {
                    return false;
                }

                return Company::query()->create($row + ['owner_id' => $ownerId]);
            },
            'contacts' => function (array $row) use ($ownerId) {
                if (Duplicates::find(Contact::class, $row['email'], $row['phone']) !== null) {
                    return false;
                }

                $company = self::company($row['company'] ?? null);
                unset($row['company']);

                return Contact::query()->create($row + ['company_id' => $company?->id, 'owner_id' => $ownerId]);
            },
            default => function (array $row) use ($ownerId) {
                $pipeline = Pipeline::query()->where('is_default', true)->first() ?? Pipeline::query()->orderBy('id')->firstOrFail();
                $stages = Stage::query()->where('pipeline_id', $pipeline->id)->orderBy('position');
                $stage = $row['stage'] === null ? null : (clone $stages)->whereRaw('lower(name) = lower(?)', [$row['stage']])->first();
                $stage ??= $stages->firstOrFail();
                $contact = $row['contact_email'] === null ? null : Contact::query()->whereRaw('lower(email) = lower(?)', [$row['contact_email']])->orderBy('id')->first();
                $company = self::company($row['company'] ?? null) ?? ($contact?->company_id === null ? null : Company::query()->find($contact->company_id));

                return Deal::query()->create([
                    'title' => $row['title'],
                    'amount' => $row['amount'] ?? 0,
                    'status' => $row['status'] ?? 'open',
                    'expected_close_date' => $row['expected_close_date'],
                    'pipeline_id' => $pipeline->id,
                    'stage_id' => $stage->id,
                    'company_id' => $company?->id,
                    'contact_id' => $contact?->id,
                    'owner_id' => $ownerId,
                ]);
            },
        };
    }

    /** An existing company with this name (case-insensitive), or null. */
    private static function company(?string $name): ?Company
    {
        return $name === null ? null : Company::query()->whereRaw('lower(name) = lower(?)', [$name])->orderBy('id')->first();
    }
}
