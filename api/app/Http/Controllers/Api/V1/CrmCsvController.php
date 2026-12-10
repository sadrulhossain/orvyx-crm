<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessImport;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Import;
use App\Models\User;
use App\Support\CompanyList;
use App\Support\ContactList;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\DealList;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV export and queued CSV import for contacts, companies and deals (`{type}` is one of the three). */
class CrmCsvController extends Controller
{
    private const MODELS = ['contacts' => Contact::class, 'companies' => Company::class, 'deals' => Deal::class];

    /** Export as CSV (same search, sort and filters as the list; limited to the records you may see) */
    public function export(Request $request, string $type): StreamedResponse
    {
        Gate::authorize('viewAny', self::MODELS[$type]);

        [$headers, $rows] = match ($type) {
            'contacts' => [
                ['name', 'email', 'phone', 'job_title', 'company', 'owner'],
                ContactList::query($request)->visibleTo($request->user())->with(['company', 'owner'])->lazy()->map(fn (Contact $c) => [$c->name, $c->email, $c->phone, $c->job_title, $c->company?->name, $c->owner?->name]),
            ],
            'companies' => [
                ['name', 'industry', 'website', 'email', 'phone', 'address', 'owner'],
                CompanyList::query($request)->visibleTo($request->user())->with('owner')->lazy()->map(fn (Company $c) => [$c->name, $c->industry, $c->website, $c->email, $c->phone, $c->address, $c->owner?->name]),
            ],
            default => [
                ['title', 'amount', 'stage', 'status', 'expected_close_date', 'company', 'contact_email', 'owner'],
                DealList::query($request)->visibleTo($request->user())->with(['stage', 'company', 'contact', 'owner'])->lazy()->map(fn (Deal $d) => [
                    $d->title, $d->amount, $d->stage?->name, $d->status, $d->expected_close_date === null ? null : Carbon::parse($d->expected_close_date)->toDateString(), $d->company?->name, $d->contact?->email, $d->owner?->name,
                ]),
            ],
        };

        return Csv::download("{$type}.csv", $headers, $rows);
    }

    /**
     * Import from CSV (queued)
     *
     * Send `file` (CSV UTF-8, first line names the columns). The file is checked and imported in the queue, all or nothing:
     * poll `GET imports/{id}`. Contacts and companies that match an existing record by email or phone are skipped. You become the owner.
     * Columns: companies `name, industry, website, email, phone, address`; contacts `name, email, phone, job_title, company`;
     * deals `title, amount, stage, status, expected_close_date, company, contact_email`.
     */
    public function import(Request $request, string $type): JsonResponse
    {
        Gate::authorize('create', self::MODELS[$type]);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:2048']])['file'];

        /** @var User $user */
        $user = $request->user();
        $import = Import::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => Storage::disk('local')->putFile('imports', $file),
            'status' => 'queued',
        ]);

        ProcessImport::dispatch($import->id);

        return response()->json(['data' => $this->present($import->refresh())], 202);
    }

    /** Import status: `queued`, `running`, `done` or `failed`, with counts and the per-line `errors` */
    public function show(Import $import): JsonResponse
    {
        Gate::authorize('view', $import);

        return response()->json(['data' => $this->present($import)]);
    }

    /** @return array<string, mixed> */
    private function present(Import $import): array
    {
        return [
            'id' => $import->id,
            'type' => $import->type,
            'file_name' => $import->file_name,
            'status' => $import->status,
            'imported' => $import->imported,
            'skipped' => $import->skipped,
            'errors' => $import->errors ?? [],
            'max_rows' => CsvImport::MAX_ROWS,
            'finished_at' => $import->finished_at,
        ];
    }
}
