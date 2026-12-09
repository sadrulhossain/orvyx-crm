<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Part of a pipeline: managed through the pipeline endpoints and permissions. */
#[Fillable(['pipeline_id', 'name', 'probability', 'position'])]
class Stage extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['pipeline_id' => 'integer', 'probability' => 'integer', 'position' => 'integer'];
    }
}
