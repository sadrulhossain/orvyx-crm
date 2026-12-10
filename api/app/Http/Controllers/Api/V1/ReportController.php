<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Reports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reports cover the records the user may see: a rep gets own numbers, `*.view_all` holders get everyone's.
 * The route needs `reports.view`.
 */
class ReportController extends Controller
{
    /** Dashboard tiles: open pipeline, won this month, win rate, new leads, overdue tasks */
    public function overview(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->reports($request)->overview()]);
    }

    /** Open deals per stage: count, value and probability-weighted value. `pipeline_id` defaults to the default pipeline. */
    public function pipeline(Request $request): JsonResponse
    {
        $input = $request->validate(['pipeline_id' => ['sometimes', 'nullable', 'integer', 'exists:pipelines,id']]);

        return response()->json(['data' => $this->reports($request)->pipelineByStage($input['pipeline_id'] ?? null)]);
    }

    /** Win rate: won against closed deals, per month. `months` is 1 to 24 (default 9). */
    public function winRate(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->reports($request)->winRate($this->months($request))]);
    }

    /** Sales cycle length: average days from creation to a won close, per month. `months` is 1 to 24 (default 9). */
    public function salesCycle(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->reports($request)->salesCycle($this->months($request))]);
    }

    /** Leads by source with the share converted. `months` is 1 to 24 (default 9). */
    public function leadsBySource(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->reports($request)->leadsBySource($this->months($request))]);
    }

    /** Activity counts per user and type. `days` is 1 to 365 (default 30). */
    public function activities(Request $request): JsonResponse
    {
        $days = (int) ($request->validate(['days' => ['sometimes', 'integer', 'between:1,365']])['days'] ?? 30);

        return response()->json(['data' => $this->reports($request)->activitiesPerUser($days)]);
    }

    /** Tasks per user: open, overdue and completed in the last `days` days (1 to 365, default 30). */
    public function tasks(Request $request): JsonResponse
    {
        $days = (int) ($request->validate(['days' => ['sometimes', 'integer', 'between:1,365']])['days'] ?? 30);

        return response()->json(['data' => $this->reports($request)->tasksPerUser($days)]);
    }

    private function months(Request $request): int
    {
        return (int) ($request->validate(['months' => ['sometimes', 'integer', 'between:1,24']])['months'] ?? 9);
    }

    private function reports(Request $request): Reports
    {
        /** @var User $user */
        $user = $request->user();

        return new Reports($user);
    }
}
