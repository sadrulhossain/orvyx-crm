<?php

namespace App\Jobs;

use App\Models\Import;
use App\Support\CrmImporters;
use App\Support\CsvImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Runs one queued CSV import: all or nothing, with the result stored on the Import row. */
class ProcessImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $importId) {}

    public function failed(\Throwable $e): void
    {
        Import::query()->whereKey($this->importId)->update([
            'status' => 'failed',
            'errors' => json_encode([['line' => 0, 'column' => 'file', 'message' => 'The import could not be completed.']]),
            'finished_at' => now(),
        ]);
        Storage::disk('local')->delete((string) Import::query()->whereKey($this->importId)->value('path'));
    }

    public function handle(): void
    {
        $import = Import::query()->find($this->importId);

        if ($import === null || $import->status !== 'queued') {
            return;
        }

        $import->update(['status' => 'running']);
        $disk = Storage::disk('local');

        try {
            $file = new UploadedFile($disk->path($import->path), $import->file_name, 'text/csv', null, true);
            $skipped = 0;
            $writer = CrmImporters::writer($import->type, $import->user_id);
            $report = CsvImport::run($file, CrmImporters::rules($import->type), function (array $row) use ($writer, &$skipped) {
                $saved = $writer($row);
                $skipped += $saved === false ? 1 : 0;

                return $saved;
            });

            $import->update([
                'status' => $report['errors'] === [] ? 'done' : 'failed',
                'imported' => $report['errors'] === [] ? $report['imported'] - $skipped : 0,
                'skipped' => $report['errors'] === [] ? $skipped : 0,
                'errors' => $report['errors'],
                'finished_at' => now(),
            ]);
        } catch (ValidationException $e) {
            $import->update([
                'status' => 'failed',
                'errors' => [['line' => 1, 'column' => 'file', 'message' => (string) collect($e->errors())->flatten()->first()]],
                'finished_at' => now(),
            ]);
        } finally {
            $disk->delete($import->path);
        }
    }
}
