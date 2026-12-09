<?php

namespace App\Support;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The Deal list's search, sort and filters. */
final class DealList
{
    /** @return Builder<Deal> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Deal::query(),
            $request,
            search: ['title'],
            sortable: ['title', 'amount', 'expected_close_date', 'created_at'],
            filters: [
                'status' => fn (Builder $q, string $status) => $q->where('status', $status),
                'pipeline_id' => fn (Builder $q, string $id) => $q->where('pipeline_id', (int) $id),
                'stage_id' => fn (Builder $q, string $id) => $q->where('stage_id', (int) $id),
                'company_id' => fn (Builder $q, string $id) => $q->where('company_id', (int) $id),
                'contact_id' => fn (Builder $q, string $id) => $q->where('contact_id', (int) $id),
                'owner_id' => fn (Builder $q, string $id) => $q->where('owner_id', (int) $id),
                'tag_id' => fn (Builder $q, string $id) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey((int) $id)),
            ],
        );
    }
}
