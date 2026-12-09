<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreActivityRequest;
use App\Http\Requests\Api\V1\UpdateActivityRequest;
use App\Http\Resources\Api\V1\ActivityResource;
use App\Models\Activity;
use App\Support\ActivityList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    private const WITH = ['owner'];

    /**
     * List activities
     *
     * Only your own unless you hold `activities.view_all`. The timeline of a record is `related_type` + `related_id`; "my tasks" is `type=task&state=open&owner_id=<you>`.
     * `sort` takes `subject`, `due_at` or `created_at`; filters: `type`, `owner_id`, `related_type`, `related_id`, `state` (`open`, `done`, `overdue`).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Activity::class);

        return ActivityResource::collection(
            ActivityList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show an activity */
    public function show(Activity $activity): ActivityResource
    {
        Gate::authorize('view', $activity);

        return new ActivityResource($activity->load(self::WITH));
    }

    /** Create an activity */
    public function store(StoreActivityRequest $request): ActivityResource
    {
        $data = $request->validated() + ['owner_id' => $request->user()->id];
        $activity = Activity::query()->create([...Arr::except($data, 'completed'), 'completed_at' => ($data['completed'] ?? false) ? now() : null]);

        return new ActivityResource($activity->load(self::WITH));
    }

    /** Update an activity. `completed` marks a task done or open again. */
    public function update(UpdateActivityRequest $request, Activity $activity): ActivityResource
    {
        $data = $request->validated();

        if (array_key_exists('completed', $data)) {
            $data['completed_at'] = $data['completed'] ? ($activity->completed_at ?? now()) : null;
        }

        // A new due date is a new reminder.
        if (array_key_exists('due_at', $data)) {
            $activity->reminded_at = null;
        }

        $activity->update(Arr::except($data, 'completed'));

        return new ActivityResource($activity->load(self::WITH));
    }

    /** Delete an activity */
    public function destroy(Activity $activity): Response
    {
        Gate::authorize('delete', $activity);
        $activity->delete();

        return response()->noContent();
    }
}
