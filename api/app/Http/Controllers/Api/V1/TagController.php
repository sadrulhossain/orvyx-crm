<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTagRequest;
use App\Http\Requests\Api\V1\UpdateTagRequest;
use App\Http\Resources\Api\V1\TagResource;
use App\Models\Tag;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TagController extends Controller
{
    /** List tags */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tag::class);

        $query = ListQuery::apply(Tag::query(), $request, search: ['name'], sortable: ['name'], default: 'name');

        return TagResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a tag */
    public function show(Tag $tag): TagResource
    {
        Gate::authorize('view', $tag);

        return new TagResource($tag);
    }

    /** Create a tag */
    public function store(StoreTagRequest $request): TagResource
    {
        return new TagResource(Tag::query()->create($request->validated()));
    }

    /** Update a tag */
    public function update(UpdateTagRequest $request, Tag $tag): TagResource
    {
        $tag->update($request->validated());

        return new TagResource($tag);
    }

    /** Delete a tag (it comes off every record) */
    public function destroy(Tag $tag): Response
    {
        Gate::authorize('delete', $tag);
        $tag->delete();

        return response()->noContent();
    }
}
