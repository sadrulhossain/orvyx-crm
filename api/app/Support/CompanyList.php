<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The Company list's search, sort and filters. */
final class CompanyList
{
    /** @return Builder<Company> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Company::query(),
            $request,
            search: ['name', 'email', 'phone'],
            sortable: ['name', 'created_at'],
            filters: [
                'owner_id' => fn (Builder $q, string $id) => $q->where('owner_id', (int) $id),
                'tag_id' => fn (Builder $q, string $id) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey((int) $id)),
            ],
        );
    }
}
