<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A CSV import waiting in the queue, running or finished. The file is deleted once it has been processed. */
#[Fillable(['user_id', 'type', 'file_name', 'path', 'status', 'imported', 'skipped', 'errors', 'finished_at'])]
class Import extends Model
{
    use Auditable;

    public const TYPES = ['contacts', 'companies', 'deals'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'imported' => 'integer', 'skipped' => 'integer', 'errors' => 'array', 'finished_at' => 'datetime'];
    }
}
