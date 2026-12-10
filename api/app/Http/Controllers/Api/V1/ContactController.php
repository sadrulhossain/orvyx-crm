<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\Api\V1\ContactResource;
use App\Models\Contact;
use App\Support\ContactList;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ContactController extends Controller
{
    private const WITH = ['owner', 'tags', 'company'];

    /**
     * List Contacts
     *
     * Only your own contacts unless you hold `contacts.view_all`. `search` matches name, email and phone; `sort` takes `name`, `email` or `created_at`; filters: `company_id`, `owner_id`, `tag_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Contact::class);

        return ContactResource::collection(
            ContactList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a contact */
    public function show(Contact $contact): ContactResource
    {
        Gate::authorize('view', $contact);

        return new ContactResource($contact->load(self::WITH));
    }

    /** Create a contact */
    public function store(StoreContactRequest $request): ContactResource
    {
        // Yours unless you name another owner.
        $data = $request->validated() + ['owner_id' => $request->user()->id];

        $contact = DB::transaction(function () use ($data): Contact {
            $contact = Contact::query()->create(Arr::except($data, 'tags'));
            $contact->syncTags($data['tags'] ?? []);

            return $contact;
        });

        return new ContactResource($contact->load(self::WITH));
    }

    /** Update a contact */
    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $contact): void {
            $contact->update(Arr::except($data, 'tags'));

            if (array_key_exists('tags', $data)) {
                $contact->syncTags($data['tags']);
            }
        });

        return new ContactResource($contact->load(self::WITH));
    }

    /** Delete a contact */
    public function destroy(Contact $contact): Response
    {
        Gate::authorize('delete', $contact);
        DB::transaction(fn () => $contact->delete());

        return response()->noContent();
    }
}
