<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;

/** Companies and contacts: a user without `<module>.view_all` reaches only the records they own. */
beforeEach(function () {
    $this->rep = actingAsRole('rep', [
        'companies.view', 'companies.create', 'companies.update', 'companies.delete',
        'contacts.view', 'contacts.create', 'contacts.update', 'contacts.delete',
        'deals.view', 'deals.create',
    ]);
    $this->other = User::factory()->create();
    $this->mine = Company::create(['name' => 'Mine', 'owner_id' => $this->rep->id]);
    $this->theirs = Company::create(['name' => 'Theirs', 'owner_id' => $this->other->id]);
    $this->myContact = Contact::create(['name' => 'My Contact', 'owner_id' => $this->rep->id]);
    $this->theirContact = Contact::create(['name' => 'Their Contact', 'owner_id' => $this->other->id]);
});

it('lists, shows, changes and deletes only own companies and contacts', function () {
    $this->getJson('/api/v1/companies')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Mine');
    $this->getJson('/api/v1/contacts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'My Contact');

    $this->getJson("/api/v1/companies/{$this->theirs->id}")->assertForbidden();
    $this->patchJson("/api/v1/companies/{$this->theirs->id}", ['name' => 'X'])->assertForbidden();
    $this->deleteJson("/api/v1/companies/{$this->theirs->id}")->assertForbidden();
    $this->getJson("/api/v1/contacts/{$this->theirContact->id}")->assertForbidden();
    $this->patchJson("/api/v1/contacts/{$this->theirContact->id}", ['name' => 'X'])->assertForbidden();
    $this->deleteJson("/api/v1/contacts/{$this->theirContact->id}")->assertForbidden();
    $this->getJson("/api/v1/companies/{$this->mine->id}")->assertOk();
});

it('lets a rep name only themselves as owner and link only visible companies and contacts', function () {
    $this->postJson('/api/v1/companies', ['name' => 'N', 'owner_id' => $this->other->id])->assertUnprocessable();
    $this->postJson('/api/v1/contacts', ['name' => 'N', 'owner_id' => $this->other->id])->assertUnprocessable();
    $this->postJson('/api/v1/contacts', ['name' => 'N', 'company_id' => $this->theirs->id])->assertUnprocessable();
    $this->postJson('/api/v1/contacts', ['name' => 'N', 'company_id' => $this->mine->id])->assertSuccessful()->assertJsonPath('data.owner_id', $this->rep->id);
});

it('keeps their records out of exports, duplicate groups and merges', function () {
    Contact::create(['name' => 'Dup A', 'email' => 'd@example.test', 'owner_id' => $this->rep->id]);
    Contact::create(['name' => 'Dup B', 'email' => 'd@example.test', 'owner_id' => $this->other->id]);

    $csv = $this->get('/api/v1/contacts/export')->assertOk()->streamedContent();
    expect($csv)->toContain('My Contact')->not->toContain('Their Contact')->not->toContain('Dup B');

    $this->getJson('/api/v1/contacts/duplicates')->assertOk()->assertJsonCount(0, 'data');

    $b = Contact::where('name', 'Dup B')->firstOrFail();
    $this->postJson('/api/v1/contacts/merge', ['keep_id' => $this->myContact->id, 'merge_ids' => [$b->id]])->assertNotFound();
    expect(Contact::find($b->id))->not->toBeNull();
});

it('shows everything to a user with view_all and lets them assign owners', function () {
    actingAsRole('manager', ['companies.view', 'companies.create', 'companies.view_all', 'contacts.view', 'contacts.view_all']);

    $this->getJson('/api/v1/companies')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/contacts')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson("/api/v1/companies/{$this->theirs->id}")->assertOk();
    $this->postJson('/api/v1/companies', ['name' => 'N', 'owner_id' => $this->other->id])->assertSuccessful()->assertJsonPath('data.owner_id', $this->other->id);
});
