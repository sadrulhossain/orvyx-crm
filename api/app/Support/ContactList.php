<?php

namespace App\Support;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The Contact list's search, sort and filters. */
final class ContactList
{
    /** @return Builder<Contact> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Contact::query(),
            $request,
            search: ['name', 'email', 'phone'],
            sortable: ['name', 'email', 'created_at'],
            filters: [
                'company_id' => fn (Builder $q, string $id) => $q->where('company_id', (int) $id),
                'owner_id' => fn (Builder $q, string $id) => $q->where('owner_id', (int) $id),
                'tag_id' => fn (Builder $q, string $id) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey((int) $id)),
            ],
        );
    }
}
