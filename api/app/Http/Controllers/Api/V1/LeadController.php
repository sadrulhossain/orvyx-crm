<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreLeadRequest;
use App\Http\Requests\Api\V1\UpdateLeadRequest;
use App\Http\Resources\Api\V1\LeadResource;
use App\Models\Lead;
use App\Support\LeadList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LeadController extends Controller
{
    private const WITH = ['owner', 'tags'];

    /**
     * List Leads
     *
     * Only your own leads unless you hold `leads.view_all`. `sort` takes `name`, `score`, `status` or `created_at`; filters: `status`, `source`, `owner_id`, `tag_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Lead::class);

        return LeadResource::collection(
            LeadList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a lead */
    public function show(Lead $lead): LeadResource
    {
        Gate::authorize('view', $lead);

        return new LeadResource($lead->load(self::WITH));
    }

    /** Create a lead */
    public function store(StoreLeadRequest $request): LeadResource
    {
        // Yours unless you name another owner.
        $data = $request->validated() + ['owner_id' => $request->user()->id];

        $lead = DB::transaction(function () use ($data): Lead {
            $lead = Lead::query()->create(Arr::except($data, 'tags'));
            $lead->syncTags($data['tags'] ?? []);

            return $lead;
        });

        return new LeadResource($lead->load(self::WITH));
    }

    /** Update a lead */
    public function update(UpdateLeadRequest $request, Lead $lead): LeadResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $lead): void {
            $lead->update(Arr::except($data, 'tags'));

            if (array_key_exists('tags', $data)) {
                $lead->syncTags($data['tags']);
            }
        });

        return new LeadResource($lead->load(self::WITH));
    }

    /** Delete a lead */
    public function destroy(Lead $lead): Response
    {
        Gate::authorize('delete', $lead);
        DB::transaction(fn () => $lead->delete());

        return response()->noContent();
    }
}
