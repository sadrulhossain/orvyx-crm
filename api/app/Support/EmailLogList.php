<?php

namespace App\Support;

use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The email log's search, sort and filters. */
final class EmailLogList
{
    /** @return Builder<EmailLog> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            EmailLog::query(),
            $request,
            search: ['to_email', 'subject'],
            sortable: ['created_at', 'to_email'],
            filters: [
                'related_type' => fn (Builder $q, string $type) => $q->where('related_type', $type),
                'related_id' => fn (Builder $q, string $id) => $q->where('related_id', (int) $id),
                'status' => fn (Builder $q, string $status) => $q->where('status', $status),
            ],
            default: '-created_at',
        );
    }
}
