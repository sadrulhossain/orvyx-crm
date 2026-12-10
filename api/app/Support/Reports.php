<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

/** The numbers behind the report endpoints. Every query is limited to the records the user may see. */
final class Reports
{
    public function __construct(private readonly User $user) {}

    /** @return list<array{stage_id: int, stage: string, probability: int, deals: int, value: string, weighted: string}> open deals per stage */
    public function pipelineByStage(?int $pipelineId): array
    {
        $pipeline = $pipelineId !== null ? Pipeline::query()->find($pipelineId) : (Pipeline::query()->where('is_default', true)->first() ?? Pipeline::query()->orderBy('id')->first());

        if ($pipeline === null) {
            return [];
        }

        $totals = $this->deals()->where('pipeline_id', $pipeline->id)->where('status', 'open')
            ->selectRaw('stage_id, count(*) as deals, coalesce(sum(amount), 0) as value')
            ->groupBy('stage_id')->get()->keyBy('stage_id');

        return $pipeline->stages()->orderBy('position')->get()->map(function ($stage) use ($totals): array {
            $row = $totals->get($stage->id);
            $value = (float) ($row->value ?? 0);

            return [
                'stage_id' => $stage->id,
                'stage' => $stage->name,
                'probability' => $stage->probability,
                'deals' => (int) ($row->deals ?? 0),
                'value' => number_format($value, 2, '.', ''),
                'weighted' => number_format($value * $stage->probability / 100, 2, '.', ''),
            ];
        })->all();
    }

    /** @return array{rate: ?float, won: int, lost: int, months: list<array{month: string, won: int, lost: int, rate: ?float}>} closed deals per month */
    public function winRate(int $months): array
    {
        $rows = $this->deals()->whereIn('status', ['won', 'lost'])->where('closed_at', '>=', $this->since($months))
            ->selectRaw("to_char(closed_at, 'YYYY-MM') as month, status, count(*) as total")
            ->groupByRaw('1, 2')->get();

        $series = [];

        foreach ($this->monthKeys($months) as $month) {
            $won = (int) $rows->where('month', $month)->where('status', 'won')->sum('total');
            $lost = (int) $rows->where('month', $month)->where('status', 'lost')->sum('total');
            $series[] = ['month' => $month, 'won' => $won, 'lost' => $lost, 'rate' => self::rate($won, $won + $lost)];
        }

        $won = array_sum(array_column($series, 'won'));
        $lost = array_sum(array_column($series, 'lost'));

        return ['rate' => self::rate($won, $won + $lost), 'won' => $won, 'lost' => $lost, 'months' => $series];
    }

    /** @return array{average_days: ?float, months: list<array{month: string, deals: int, average_days: ?float}>} days from creation to a won close */
    public function salesCycle(int $months): array
    {
        $rows = $this->deals()->where('status', 'won')->where('closed_at', '>=', $this->since($months))
            ->selectRaw("to_char(closed_at, 'YYYY-MM') as month, count(*) as total, avg(extract(epoch from (closed_at - created_at)) / 86400) as days")
            ->groupByRaw('1')->get()->keyBy('month');

        $series = array_map(fn (string $month): array => [
            'month' => $month,
            'deals' => (int) ($rows[$month]->total ?? 0),
            'average_days' => isset($rows[$month]) ? round((float) $rows[$month]->days, 1) : null,
        ], $this->monthKeys($months));

        $deals = array_sum(array_column($series, 'deals'));
        $weighted = array_sum(array_map(fn (array $m) => $m['deals'] * ($m['average_days'] ?? 0), $series));

        return ['average_days' => $deals > 0 ? round($weighted / $deals, 1) : null, 'months' => $series];
    }

    /** @return list<array{source: string, leads: int, converted: int, rate: ?float}> */
    public function leadsBySource(int $months): array
    {
        return Lead::query()->visibleTo($this->user)->toBase()->where('created_at', '>=', $this->since($months))
            ->selectRaw("coalesce(source, 'unknown') as source, count(*) as leads, count(*) filter (where status = 'converted') as converted")
            ->groupByRaw('1')->orderByDesc('leads')->get()
            ->map(fn ($row): array => ['source' => $row->source, 'leads' => (int) $row->leads, 'converted' => (int) $row->converted, 'rate' => self::rate((int) $row->converted, (int) $row->leads)])
            ->all();
    }

    /** @return list<array{user_id: int, user: string, total: int, types: array<string, int>}> activities created in the last `$days` days, per owner */
    public function activitiesPerUser(int $days): array
    {
        $rows = Activity::query()->visibleTo($this->user)->toBase()->where('activities.created_at', '>=', now()->subDays($days)->startOfDay())
            ->join('users', 'users.id', '=', 'activities.owner_id')
            ->selectRaw('users.id as user_id, users.name as user, activities.type, count(*) as total')
            ->groupBy('users.id', 'users.name', 'activities.type')->get();

        return $rows->groupBy('user_id')->map(fn ($group): array => [
            'user_id' => (int) $group->first()->user_id,
            'user' => $group->first()->user,
            'total' => (int) $group->sum('total'),
            'types' => $group->pluck('total', 'type')->map(fn ($n) => (int) $n)->all(),
        ])->sortByDesc('total')->values()->all();
    }

    /** @return list<array{user_id: int, user: string, open: int, overdue: int, completed: int}> tasks per owner; `completed` counts the last `$days` days */
    public function tasksPerUser(int $days): array
    {
        $since = now()->subDays($days)->startOfDay();

        return Activity::query()->visibleTo($this->user)->toBase()->where('type', 'task')
            ->join('users', 'users.id', '=', 'activities.owner_id')
            ->selectRaw('users.id as user_id, users.name as user')
            ->selectRaw('count(*) filter (where completed_at is null) as open')
            ->selectRaw('count(*) filter (where completed_at is null and due_at < ?) as overdue', [now()])
            ->selectRaw('count(*) filter (where completed_at >= ?) as completed', [$since])
            ->groupBy('users.id', 'users.name')->orderByDesc('open')->get()
            ->map(fn ($r): array => ['user_id' => (int) $r->user_id, 'user' => $r->user, 'open' => (int) $r->open, 'overdue' => (int) $r->overdue, 'completed' => (int) $r->completed])
            ->all();
    }

    /** @return array<string, int|float|string|null> the dashboard tiles */
    public function overview(): array
    {
        $open = $this->deals()->where('status', 'open');
        $startOfMonth = now()->startOfMonth();
        $won = $this->deals()->where('status', 'won')->where('closed_at', '>=', $startOfMonth);

        return [
            'open_deals' => (clone $open)->count(),
            'open_value' => number_format((float) (clone $open)->sum('amount'), 2, '.', ''),
            'won_this_month' => (clone $won)->count(),
            'won_value_this_month' => number_format((float) (clone $won)->sum('amount'), 2, '.', ''),
            'win_rate' => $this->winRate(12)['rate'],
            'new_leads' => Lead::query()->visibleTo($this->user)->toBase()->where('status', 'new')->count(),
            'overdue_tasks' => Activity::query()->visibleTo($this->user)->toBase()->where('type', 'task')->whereNull('completed_at')->where('due_at', '<', now())->count(),
        ];
    }

    private function deals(): Builder
    {
        return Deal::query()->visibleTo($this->user)->toBase();
    }

    private function since(int $months): Carbon
    {
        return now()->subMonthsNoOverflow($months - 1)->startOfMonth();
    }

    /** @return list<string> `YYYY-MM`, oldest first, the current month last */
    private function monthKeys(int $months): array
    {
        $from = $this->since($months);

        return array_map(fn (int $i): string => $from->copy()->addMonthsNoOverflow($i)->format('Y-m'), range(0, $months - 1));
    }

    private static function rate(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }
}
