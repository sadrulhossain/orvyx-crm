<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConvertLeadRequest;
use App\Http\Resources\Api\V1\DealResource;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadConversionController extends Controller
{
    /**
     * Convert a lead into a deal
     *
     * Reuses a contact with the same email and a company with the same name, otherwise creates them.
     * The deal keeps the lead's owner and tags. A lead converts once.
     */
    public function __invoke(ConvertLeadRequest $request, Lead $lead): DealResource
    {
        $data = $request->validated();

        $deal = DB::transaction(function () use ($request, $lead, $data): Deal {
            // Locked so two requests cannot both convert it.
            $lead = Lead::query()->lockForUpdate()->findOrFail($lead->id);

            if ($lead->status === Lead::CONVERTED) {
                throw ValidationException::withMessages(['lead' => 'This lead is already converted.']);
            }

            $owner = $lead->owner_id ?? $request->user()->id;
            $company = null;

            if ($lead->company_name !== null) {
                $company = Company::query()->visibleTo($request->user())->whereRaw('lower(name) = lower(?)', [$lead->company_name])->orderBy('id')->first()
                    ?? Company::query()->create(['name' => $lead->company_name, 'owner_id' => $owner]);
            }

            $contact = $lead->email === null
                ? null
                : Contact::query()->visibleTo($request->user())->whereRaw('lower(email) = lower(?)', [$lead->email])->orderBy('id')->first();
            $contact ??= Contact::query()->create([
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'company_id' => $company?->id,
                'owner_id' => $owner,
            ]);

            $deal = Deal::query()->create([
                'title' => $lead->company_name ?? $lead->name,
                ...$data,
                'company_id' => $company === null ? $contact->company_id : $company->id,
                'contact_id' => $contact->id,
                'owner_id' => $owner,
            ]);
            $deal->syncTags($lead->tags()->pluck('tags.id')->all());

            $lead->forceFill(['status' => Lead::CONVERTED, 'converted_at' => now(), 'contact_id' => $contact->id, 'deal_id' => $deal->id])->save();

            return $deal;
        });

        return new DealResource($deal->load('owner', 'tags', 'stage', 'company', 'contact'));
    }
}
