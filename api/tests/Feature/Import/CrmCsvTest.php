<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Import;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\PipelineModuleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PipelineModuleSeeder::class);
    Storage::fake('local');
});

function crmCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('data.csv', $content);
}

it('requires authentication and permission', function () {
    $this->postJson('/api/v1/contacts/import')->assertUnauthorized();
    $this->getJson('/api/v1/contacts/export')->assertUnauthorized();
    $this->getJson('/api/v1/contacts/duplicates')->assertUnauthorized();
    $this->postJson('/api/v1/contacts/merge')->assertUnauthorized();

    actingAsRole('nobody');
    $this->postJson('/api/v1/contacts/import', ['file' => crmCsv("name\nA")])->assertForbidden();
    $this->getJson('/api/v1/companies/export')->assertForbidden();
    $this->getJson('/api/v1/companies/duplicates')->assertForbidden();
    $this->postJson('/api/v1/companies/merge', [])->assertForbidden();
});

it('imports contacts through the queue and skips duplicates by email or phone', function () {
    $rep = actingAsRole('rep', ['contacts.view', 'contacts.create']);
    Company::create(['name' => 'Acme Ltd']);
    Contact::create(['name' => 'Existing', 'email' => 'old@example.com']);
    Contact::create(['name' => 'Phone', 'phone' => '+880 1711-000111']);

    $csv = "name,email,phone,job_title,company\nNew One,new@example.com,,CEO,acme ltd\nDup Mail,OLD@example.com,,,\nDup Phone,,01711000111,,\nNew One Again,new@example.com,,,\n";
    $id = $this->postJson('/api/v1/contacts/import', ['file' => crmCsv($csv)])->assertStatus(202)->json('data.id');

    $this->getJson("/api/v1/imports/{$id}")->assertOk()
        ->assertJsonPath('data.status', 'done')->assertJsonPath('data.imported', 1)->assertJsonPath('data.skipped', 3);

    $new = Contact::where('email', 'new@example.com')->sole();
    expect($new->owner_id)->toBe($rep->id)->and($new->company->name)->toBe('Acme Ltd');
    expect(Storage::disk('local')->allFiles('imports'))->toBe([]);
});

it('imports nothing when a line is invalid and reports each problem', function () {
    actingAsRole('rep', ['contacts.view', 'contacts.create']);
    $id = $this->postJson('/api/v1/contacts/import', ['file' => crmCsv("name,email,phone,job_title,company\nGood,good@example.com,,,\n,bad-email,,,\n")])->json('data.id');

    $this->getJson("/api/v1/imports/{$id}")->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.imported', 0)
        ->assertJsonPath('data.errors.0.line', 3);
    expect(Contact::count())->toBe(0);

    $missing = $this->postJson('/api/v1/contacts/import', ['file' => crmCsv("name\nA")])->json('data.id');
    $this->getJson("/api/v1/imports/{$missing}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.errors.0.column', 'file');
});

it('imports companies and deals', function () {
    actingAsRole('rep', ['companies.create', 'deals.create']);
    $this->postJson('/api/v1/companies/import', ['file' => crmCsv("name,industry,website,email,phone,address\nAcme,Retail,,hello@acme.test,,\n")])->assertStatus(202);
    $this->postJson('/api/v1/deals/import', ['file' => crmCsv("title,amount,stage,status,expected_close_date,company,contact_email\nBig deal,250000,proposal,won,2026-12-31,Acme,\n")])->assertStatus(202);

    $stage = Pipeline::firstOrFail()->stages()->where('name', 'Proposal')->value('id');
    $deal = Deal::sole();
    expect(Company::count())->toBe(1)->and($deal->stage_id)->toBe($stage)->and($deal->status)->toBe('won')->and($deal->company->name)->toBe('Acme');
});

it('shows an import only to the user who started it', function () {
    actingAsRole('rep', ['contacts.create']);
    $id = $this->postJson('/api/v1/contacts/import', ['file' => crmCsv("name,email,phone,job_title,company\nA,a@example.com,,,\n")])->json('data.id');

    actingAsRole('other', ['contacts.create']);
    $this->getJson("/api/v1/imports/{$id}")->assertForbidden();
    expect(Import::count())->toBe(1);
});

it('exports contacts and the deals the user may see', function () {
    $rep = actingAsRole('rep', ['contacts.view', 'deals.view']);
    $company = Company::create(['name' => 'Acme']);
    Contact::create(['name' => '=cmd', 'email' => 'c@example.com', 'company_id' => $company->id, 'owner_id' => $rep->id]);
    $pipeline = Pipeline::firstOrFail();
    $stage = $pipeline->stages()->value('id');
    Deal::create(['title' => 'Mine', 'pipeline_id' => $pipeline->id, 'stage_id' => $stage, 'owner_id' => $rep->id]);
    Deal::create(['title' => 'Theirs', 'pipeline_id' => $pipeline->id, 'stage_id' => $stage, 'owner_id' => User::factory()->create()->id]);

    $contacts = $this->get('/api/v1/contacts/export')->assertOk()->streamedContent();
    expect($contacts)->toContain("'=cmd")->toContain('Acme');
    $deals = $this->get('/api/v1/deals/export')->assertOk()->streamedContent();
    expect($deals)->toContain('Mine')->not->toContain('Theirs');
});

it('lists duplicate groups by email or phone, also through a third record', function () {
    actingAsRole('rep', ['contacts.update', 'contacts.view_all']);
    Contact::create(['name' => 'A', 'email' => 'x@example.com']);
    Contact::create(['name' => 'B', 'email' => 'X@example.com', 'phone' => '+8801711000222']);
    Contact::create(['name' => 'C', 'phone' => '01711-000222']);
    Contact::create(['name' => 'Unique', 'email' => 'u@example.com']);

    $groups = $this->getJson('/api/v1/contacts/duplicates')->assertOk()->assertJsonCount(1, 'data')->json('data');
    expect(collect($groups[0]['records'])->pluck('name')->all())->toBe(['A', 'B', 'C']);
});

it('merges duplicates: keeps one, moves relations, fills blanks and unions tags', function () {
    actingAsRole('rep', ['contacts.update', 'contacts.delete', 'contacts.view_all']);
    $tagA = Tag::create(['name' => 'A']);
    $tagB = Tag::create(['name' => 'B']);
    $keep = Contact::create(['name' => 'Keep', 'email' => 'k@example.com']);
    $keep->syncTags([$tagA->id]);
    $gone = Contact::create(['name' => 'Gone', 'email' => 'k@example.com', 'phone' => '01711000333', 'job_title' => 'CTO']);
    $gone->syncTags([$tagB->id]);
    $pipeline = Pipeline::firstOrFail();
    $deal = Deal::create(['title' => 'D', 'pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages()->value('id'), 'contact_id' => $gone->id]);

    $this->postJson('/api/v1/contacts/merge', ['keep_id' => $keep->id, 'merge_ids' => [$gone->id], 'values' => ['job_title' => 'CEO']])
        ->assertOk()->assertJsonPath('data.merged', 1);

    expect(Contact::find($gone->id))->toBeNull()
        ->and($deal->refresh()->contact_id)->toBe($keep->id)
        ->and($keep->refresh()->phone)->toBe('01711000333')
        ->and($keep->job_title)->toBe('CEO')
        ->and($keep->tags()->pluck('tags.name')->all())->toBe(['A', 'B']);
});

it('rejects a merge without delete permission or with bad input', function () {
    $a = Company::create(['name' => 'A']);
    $b = Company::create(['name' => 'B']);

    actingAsRole('editor', ['companies.update', 'companies.view_all']);
    $this->postJson('/api/v1/companies/merge', ['keep_id' => $a->id, 'merge_ids' => [$b->id]])->assertForbidden();

    actingAsRole('full', ['companies.update', 'companies.delete', 'companies.view_all']);
    $this->postJson('/api/v1/companies/merge', ['keep_id' => $a->id, 'merge_ids' => [$a->id]])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['merge_ids.0']]]);
    $this->postJson('/api/v1/companies/merge', ['keep_id' => 999999, 'merge_ids' => []])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['keep_id', 'merge_ids']]]);
});
