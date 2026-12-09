<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDealRequest;
use App\Http\Requests\Api\V1\UpdateDealRequest;
use App\Http\Resources\Api\V1\DealResource;
use App\Models\Deal;
use App\Support\DealList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DealController extends Controller
{
    private const WITH = ['owner', 'tags', 'stage', 'company', 'contact'];

    /**
     * List Deals
     *
     * Only your own deals unless you hold `deals.view_all`. `sort` takes `title`, `amount`, `expected_close_date` or `created_at`; filters: `status`, `pipeline_id`, `stage_id`, `company_id`, `contact_id`, `owner_id`, `tag_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Deal::class);

        return DealResource::collection(
            DealList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a deal */
    public function show(Deal $deal): DealResource
    {
        Gate::authorize('view', $deal);

        return new DealResource($deal->load(self::WITH));
    }

    /** Create a deal */
    public function store(StoreDealRequest $request): DealResource
    {
        // Yours unless you name another owner.
        $data = $request->validated() + ['owner_id' => $request->user()->id];

        $deal = DB::transaction(function () use ($data): Deal {
            $deal = Deal::query()->create(Arr::except($data, 'tags'));
            $deal->syncTags($data['tags'] ?? []);

            return $deal;
        });

        return new DealResource($deal->load(self::WITH));
    }

    /** Update a deal */
    public function update(UpdateDealRequest $request, Deal $deal): DealResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $deal): void {
            $deal->update(Arr::except($data, 'tags'));

            if (array_key_exists('tags', $data)) {
                $deal->syncTags($data['tags']);
            }
        });

        return new DealResource($deal->load(self::WITH));
    }

    /** Delete a deal */
    public function destroy(Deal $deal): Response
    {
        Gate::authorize('delete', $deal);
        DB::transaction(fn () => $deal->delete());

        return response()->noContent();
    }
}
