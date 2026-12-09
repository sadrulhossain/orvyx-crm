<?php

namespace App\Support;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The Lead list's search, sort and filters. */
final class LeadList
{
    /** @return Builder<Lead> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Lead::query(),
            $request,
            search: ['name', 'email', 'phone', 'company_name'],
            sortable: ['name', 'score', 'status', 'created_at'],
            filters: [
                'status' => fn (Builder $q, string $status) => $q->where('status', $status),
                'source' => fn (Builder $q, string $source) => $q->where('source', $source),
                'owner_id' => fn (Builder $q, string $id) => $q->where('owner_id', (int) $id),
                'tag_id' => fn (Builder $q, string $id) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey((int) $id)),
            ],
        );
    }
}
