<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePipelineRequest;
use App\Http\Requests\Api\V1\UpdatePipelineRequest;
use App\Http\Resources\Api\V1\PipelineResource;
use App\Models\Pipeline;
use App\Support\PipelineWriter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PipelineController extends Controller
{
    /** List pipelines with their stages */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Pipeline::class);

        return PipelineResource::collection(Pipeline::query()->with('stages')->orderBy('id')->paginate(100));
    }

    /** Show a pipeline */
    public function show(Pipeline $pipeline): PipelineResource
    {
        Gate::authorize('view', $pipeline);

        return new PipelineResource($pipeline->load('stages'));
    }

    /** Create a pipeline */
    public function store(StorePipelineRequest $request): PipelineResource
    {
        return new PipelineResource(PipelineWriter::save(new Pipeline, $request->validated()));
    }

    /**
     * Update a pipeline
     *
     * `stages` replaces the list: send `id` to keep a stage, array order is the board order.
     * A stage that still has deals cannot be removed.
     */
    public function update(UpdatePipelineRequest $request, Pipeline $pipeline): PipelineResource
    {
        return new PipelineResource(PipelineWriter::save($pipeline, $request->validated()));
    }

    /** Delete a pipeline (not the default one, and only without deals) */
    public function destroy(Pipeline $pipeline): Response
    {
        Gate::authorize('delete', $pipeline);

        if ($pipeline->is_default || $pipeline->deals()->exists()) {
            throw ValidationException::withMessages(['pipeline' => 'The default pipeline and pipelines with deals cannot be deleted.']);
        }

        $pipeline->delete();

        return response()->noContent();
    }
}
