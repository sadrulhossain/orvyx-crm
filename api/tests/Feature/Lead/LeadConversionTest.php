<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->rep = User::factory()->create()->assignRole('sales_rep');
    Passport::actingAs($this->rep, [], 'api');
});

it('converts once into a deal, reusing the company', function () {
    $company = Company::create(['name' => 'Acme Ltd', 'owner_id' => $this->rep->id]);
    $id = $this->postJson('/api/v1/leads', ['name' => 'Rina', 'email' => 'rina@example.test', 'company_name' => 'acme ltd', 'score' => 70])->json('data.id');

    $this->postJson("/api/v1/leads/{$id}/convert", ['amount' => 5000])
        ->assertSuccessful()
        ->assertJsonPath('data.company_id', $company->id)
        ->assertJsonPath('data.contact_name', 'Rina')
        ->assertJsonPath('data.owner_id', $this->rep->id);

    expect(Lead::find($id)->status)->toBe('converted')->and(Company::count())->toBe(1)->and(Contact::count())->toBe(1);

    $this->postJson("/api/v1/leads/{$id}/convert")->assertUnprocessable();
    $this->patchJson("/api/v1/leads/{$id}", ['status' => 'new'])->assertUnprocessable();
});

it('keeps a rep out of leads owned by others', function () {
    $theirs = Lead::create(['name' => 'X', 'owner_id' => User::factory()->create()->id]);

    $this->postJson("/api/v1/leads/{$theirs->id}/convert")->assertForbidden();
    $this->getJson("/api/v1/leads/{$theirs->id}")->assertForbidden();
    $this->getJson('/api/v1/leads')->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/leads', ['name' => 'Y', 'status' => 'converted'])->assertUnprocessable();
});
