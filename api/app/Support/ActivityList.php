<?php

namespace App\Support;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The Activity list's search, sort and filters (the timeline and "my tasks" are filters of it). */
final class ActivityList
{
    /** @return Builder<Activity> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Activity::query(),
            $request,
            search: ['subject', 'body'],
            sortable: ['subject', 'due_at', 'created_at'],
            filters: [
                'type' => fn (Builder $q, string $type) => $q->where('type', $type),
                'owner_id' => fn (Builder $q, string $id) => $q->where('owner_id', (int) $id),
                'related_type' => fn (Builder $q, string $type) => $q->where('related_type', $type),
                'related_id' => fn (Builder $q, string $id) => $q->where('related_id', (int) $id),
                'state' => fn (Builder $q, string $state) => match ($state) {
                    'open' => $q->whereNull('completed_at'),
                    'done' => $q->whereNotNull('completed_at'),
                    'overdue' => $q->whereNull('completed_at')->where('due_at', '<', now()),
                    default => $q,
                },
            ],
            default: '-created_at',
        );
    }
}
