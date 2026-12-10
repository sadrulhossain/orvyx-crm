<?php

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\EmailLog;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\PipelineModuleSeeder;
use Illuminate\Support\Facades\DB;

/** Number of queries one request runs. */
function queriesFor($test, string $url): int
{
    $count = 0;
    DB::listen(function () use (&$count) {
        $count++;
    });
    $test->getJson($url)->assertOk();

    return $count;
}

function crmRecords(int $n, User $owner): void
{
    $pipeline = Pipeline::firstOrFail();
    $tag = Tag::firstOrCreate(['name' => 'T']);

    for ($i = 0; $i < $n; $i++) {
        $company = Company::create(['name' => "Co {$i}", 'owner_id' => $owner->id]);
        $contact = Contact::create(['name' => "P {$i}", 'email' => "p{$i}@example.test", 'company_id' => $company->id, 'owner_id' => $owner->id]);
        $lead = Lead::create(['name' => "L {$i}", 'email' => "l{$i}@example.test", 'owner_id' => $owner->id]);
        $deal = Deal::create(['title' => "D {$i}", 'pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages()->value('id'), 'company_id' => $company->id, 'contact_id' => $contact->id, 'owner_id' => $owner->id]);
        $company->tags()->attach($tag);
        $contact->tags()->attach($tag);
        $deal->tags()->attach($tag);
        $lead->tags()->attach($tag);
        Activity::create(['type' => 'task', 'subject' => 'S', 'related_type' => 'deal', 'related_id' => $deal->id, 'owner_id' => $owner->id]);
        EmailLog::query()->forceCreate(['related_type' => 'contact', 'related_id' => $contact->id, 'to_email' => $contact->email, 'subject' => 'S', 'body' => 'B', 'status' => 'sent', 'owner_id' => $owner->id]);
    }
}

it('runs the same number of queries for 2 rows as for 12 on every list endpoint', function (string $url) {
    $this->seed(PipelineModuleSeeder::class);
    $user = actingAsRole('all', [
        'companies.view', 'contacts.view', 'leads.view', 'deals.view', 'activities.view', 'email_logs.view', 'tags.view', 'pipelines.view',
        'companies.view_all', 'contacts.view_all', 'leads.view_all', 'deals.view_all', 'activities.view_all', 'email_logs.view_all', 'reports.view',
    ]);

    crmRecords(2, $user);
    queriesFor($this, $url); // warm caches (permissions)
    $few = queriesFor($this, $url);

    crmRecords(10, $user);
    $many = queriesFor($this, $url);

    expect($many)->toBe($few);
})->with(['/api/v1/companies', '/api/v1/contacts', '/api/v1/leads', '/api/v1/deals', '/api/v1/activities', '/api/v1/email-logs', '/api/v1/pipelines', '/api/v1/tags']);
