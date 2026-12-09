<?php

use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DealModuleSeeder;
use Database\Seeders\PipelineModuleSeeder;

const DEAL_REP = ['deals.view', 'deals.create', 'deals.update', 'deals.delete'];

beforeEach(fn () => $this->seed(PipelineModuleSeeder::class));

it('requires authentication and permission', function () {
    $this->getJson('/api/v1/deals')->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/deals')->assertForbidden();
    $this->postJson('/api/v1/deals', ['title' => 'D'])->assertForbidden();
});

it('defaults the pipeline, stage and owner, and tracks closing', function () {
    $rep = actingAsRole('rep', DEAL_REP);
    $stages = Pipeline::firstOrFail()->stages()->pluck('id');
    $tag = Tag::create(['name' => 'Hot']);

    $id = $this->postJson('/api/v1/deals', ['title' => 'D', 'amount' => '1500.50', 'tags' => [$tag->id]])
        ->assertSuccessful()
        ->assertJsonPath('data.stage_id', $stages[0])
        ->assertJsonPath('data.owner_id', $rep->id)
        ->assertJsonPath('data.amount', '1500.50')
        ->assertJsonPath('data.tags.0.name', 'Hot')
        ->json('data.id');

    $this->patchJson("/api/v1/deals/{$id}", ['stage_id' => $stages[1], 'status' => 'lost', 'lost_reason' => 'Price'])->assertOk()->assertJsonPath('data.lost_reason', 'Price');
    expect(Deal::find($id)->closed_at)->not->toBeNull();

    $this->patchJson("/api/v1/deals/{$id}", ['status' => 'open'])->assertOk()->assertJsonPath('data.closed_at', null)->assertJsonPath('data.lost_reason', null);
});

it('hides deals owned by others without view_all', function () {
    $pipeline = Pipeline::firstOrFail();
    $theirs = Deal::create(['title' => 'Theirs', 'pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages()->value('id'), 'owner_id' => User::factory()->create()->id]);
    $rep = actingAsRole('rep', DEAL_REP);

    $this->getJson('/api/v1/deals')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/deals?search=Theirs')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/deals/{$theirs->id}")->assertForbidden();
    $this->patchJson("/api/v1/deals/{$theirs->id}", ['title' => 'Mine'])->assertForbidden();
    $this->deleteJson("/api/v1/deals/{$theirs->id}")->assertForbidden();
    $this->postJson('/api/v1/deals', ['title' => 'D', 'owner_id' => $theirs->owner_id])->assertUnprocessable();

    actingAsRole('manager', [...DEAL_REP, 'deals.view_all']);
    $this->getJson('/api/v1/deals')->assertJsonCount(1, 'data');
    $this->patchJson("/api/v1/deals/{$theirs->id}", ['owner_id' => $rep->id])->assertOk()->assertJsonPath('data.owner_id', $rep->id);
});

it('rejects a stage from another pipeline and other invalid input', function () {
    actingAsRole('rep', DEAL_REP);
    $other = Pipeline::create(['name' => 'Other']);
    $foreign = $other->stages()->create(['name' => 'X', 'position' => 0]);

    $this->postJson('/api/v1/deals', ['title' => '', 'amount' => -1, 'stage_id' => $foreign->id])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['title', 'amount', 'stage_id']]]);

    $id = $this->postJson('/api/v1/deals', ['title' => 'D'])->json('data.id');
    $this->patchJson("/api/v1/deals/{$id}", ['pipeline_id' => $other->id])->assertOk()->assertJsonPath('data.stage_id', $foreign->id);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(DealModuleSeeder::class);
    $this->seed(DealModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'deals.view')->count())->toBe(1);
});
