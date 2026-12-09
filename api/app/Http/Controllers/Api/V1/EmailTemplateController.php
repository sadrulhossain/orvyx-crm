<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEmailTemplateRequest;
use App\Http\Requests\Api\V1\UpdateEmailTemplateRequest;
use App\Http\Resources\Api\V1\EmailTemplateResource;
use App\Models\EmailTemplate;
use App\Support\MergeFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EmailTemplateController extends Controller
{
    /** List email templates */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EmailTemplate::class);

        return EmailTemplateResource::collection(EmailTemplate::query()->orderBy('name')->paginate(100));
    }

    /** List the merge fields a template may use, such as `{first_name}` */
    public function fields(): JsonResponse
    {
        Gate::authorize('viewAny', EmailTemplate::class);

        return response()->json(['data' => MergeFields::NAMES]);
    }

    /** Show an email template */
    public function show(EmailTemplate $emailTemplate): EmailTemplateResource
    {
        Gate::authorize('view', $emailTemplate);

        return new EmailTemplateResource($emailTemplate);
    }

    /** Create an email template */
    public function store(StoreEmailTemplateRequest $request): EmailTemplateResource
    {
        return new EmailTemplateResource(EmailTemplate::query()->create($request->validated()));
    }

    /** Update an email template */
    public function update(UpdateEmailTemplateRequest $request, EmailTemplate $emailTemplate): EmailTemplateResource
    {
        $emailTemplate->update($request->validated());

        return new EmailTemplateResource($emailTemplate);
    }

    /** Delete an email template */
    public function destroy(EmailTemplate $emailTemplate): Response
    {
        Gate::authorize('delete', $emailTemplate);
        $emailTemplate->delete();

        return response()->noContent();
    }
}
