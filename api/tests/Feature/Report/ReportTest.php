<?php

use App\Models\Activity;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use Database\Seeders\PipelineModuleSeeder;

beforeEach(fn () => $this->seed(PipelineModuleSeeder::class));

function reportDeal(User $owner, array $attrs = []): Deal
{
    $pipeline = Pipeline::firstOrFail();

    return Deal::create($attrs + ['title' => 'D', 'pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages()->orderBy('position')->value('id'), 'owner_id' => $owner->id, 'amount' => 1000]);
}

it('requires authentication and the reports permission', function () {
    foreach (['overview', 'pipeline', 'win-rate', 'sales-cycle', 'leads-by-source', 'activities', 'tasks'] as $report) {
        $this->getJson("/api/v1/reports/{$report}")->assertUnauthorized();
    }

    actingAsRole('nobody');
    foreach (['overview', 'pipeline', 'win-rate', 'sales-cycle', 'leads-by-source', 'activities', 'tasks'] as $report) {
        $this->getJson("/api/v1/reports/{$report}")->assertForbidden();
    }
});

it('totals open deals per stage with a weighted value', function () {
    $rep = actingAsRole('rep', ['reports.view', 'deals.view']);
    reportDeal($rep, ['amount' => 1000]);
    reportDeal($rep, ['amount' => 500]);
    reportDeal($rep, ['status' => 'won']);

    $first = $this->getJson('/api/v1/reports/pipeline')->assertOk()->json('data.0');

    expect($first)->toMatchArray(['stage' => 'Qualification', 'deals' => 2, 'value' => '1500.00', 'weighted' => '150.00']);
});

it('computes win rate and sales cycle per month', function () {
    $rep = actingAsRole('rep', ['reports.view']);
    $won = reportDeal($rep, ['status' => 'won']);
    $won->forceFill(['created_at' => now()->subDays(20)])->save();
    reportDeal($rep, ['status' => 'won']);
    reportDeal($rep, ['status' => 'lost']);
    reportDeal($rep, ['status' => 'lost']);

    $this->getJson('/api/v1/reports/win-rate?months=3')->assertOk()
        ->assertJsonPath('data.won', 2)->assertJsonPath('data.lost', 2)->assertJsonPath('data.rate', 50)
        ->assertJsonCount(3, 'data.months');

    $cycle = $this->getJson('/api/v1/reports/sales-cycle?months=3')->assertOk()->json('data');
    expect($cycle['average_days'])->toBeGreaterThan(9)->toBeLessThan(11);
    $this->getJson('/api/v1/reports/win-rate?months=99')->assertUnprocessable();
});

it('groups leads by source with the converted share', function () {
    $rep = actingAsRole('rep', ['reports.view', 'leads.view']);
    Lead::create(['name' => 'A', 'source' => 'website', 'owner_id' => $rep->id]);
    Lead::create(['name' => 'B', 'source' => 'website', 'owner_id' => $rep->id])->forceFill(['status' => 'converted'])->save();
    Lead::create(['name' => 'C', 'owner_id' => $rep->id]);

    $rows = collect($this->getJson('/api/v1/reports/leads-by-source')->assertOk()->json('data'))->keyBy('source');

    expect($rows['website'])->toMatchArray(['leads' => 2, 'converted' => 1, 'rate' => 50])
        ->and($rows['unknown']['leads'])->toBe(1);
});

it('counts activities and tasks per user', function () {
    $rep = actingAsRole('rep', ['reports.view']);
    Activity::create(['type' => 'call', 'subject' => 'x', 'owner_id' => $rep->id]);
    Activity::create(['type' => 'task', 'subject' => 'y', 'owner_id' => $rep->id, 'due_at' => now()->subDay()]);
    Activity::create(['type' => 'task', 'subject' => 'z', 'owner_id' => $rep->id, 'completed_at' => now()]);

    $this->getJson('/api/v1/reports/activities')->assertOk()
        ->assertJsonPath('data.0.total', 3)->assertJsonPath('data.0.types.task', 2);
    $this->getJson('/api/v1/reports/tasks')->assertOk()
        ->assertJsonPath('data.0.open', 1)->assertJsonPath('data.0.overdue', 1)->assertJsonPath('data.0.completed', 1);
});

it('limits a rep to own records and lets view_all see everyone', function () {
    $other = User::factory()->create();
    reportDeal($other);
    $rep = actingAsRole('rep', ['reports.view']);
    reportDeal($rep);

    $this->getJson('/api/v1/reports/overview')->assertOk()->assertJsonPath('data.open_deals', 1);

    actingAsRole('manager', ['reports.view', 'deals.view_all']);
    $this->getJson('/api/v1/reports/overview')->assertOk()->assertJsonPath('data.open_deals', 2);
});
