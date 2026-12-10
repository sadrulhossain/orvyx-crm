<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCompanyRequest;
use App\Http\Requests\Api\V1\UpdateCompanyRequest;
use App\Http\Resources\Api\V1\CompanyResource;
use App\Models\Company;
use App\Support\CompanyList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    private const WITH = ['owner', 'tags'];

    /**
     * List Companies
     *
     * Only your own companies unless you hold `companies.view_all`. `search` matches name, email and phone; `sort` takes `name` or `created_at`; filters: `owner_id`, `tag_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Company::class);

        return CompanyResource::collection(
            CompanyList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a company */
    public function show(Company $company): CompanyResource
    {
        Gate::authorize('view', $company);

        return new CompanyResource($company->load(self::WITH));
    }

    /** Create a company */
    public function store(StoreCompanyRequest $request): CompanyResource
    {
        // Yours unless you name another owner.
        $data = $request->validated() + ['owner_id' => $request->user()->id];

        $company = DB::transaction(function () use ($data): Company {
            $company = Company::query()->create(Arr::except($data, 'tags'));
            $company->syncTags($data['tags'] ?? []);

            return $company;
        });

        return new CompanyResource($company->load(self::WITH));
    }

    /** Update a company */
    public function update(UpdateCompanyRequest $request, Company $company): CompanyResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $company): void {
            $company->update(Arr::except($data, 'tags'));

            if (array_key_exists('tags', $data)) {
                $company->syncTags($data['tags']);
            }
        });

        return new CompanyResource($company->load(self::WITH));
    }

    /** Delete a company */
    public function destroy(Company $company): Response
    {
        Gate::authorize('delete', $company);
        DB::transaction(fn () => $company->delete());

        return response()->noContent();
    }
}
