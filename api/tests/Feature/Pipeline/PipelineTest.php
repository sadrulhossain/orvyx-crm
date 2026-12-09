<?php

use App\Models\Deal;
use App\Models\Pipeline;
use Database\Seeders\PipelineModuleSeeder;

const PIPELINE_ALL = ['pipelines.view', 'pipelines.create', 'pipelines.update', 'pipelines.delete'];

it('requires authentication and permission', function () {
    $this->getJson('/api/v1/pipelines')->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/pipelines')->assertForbidden();
    $this->postJson('/api/v1/pipelines', [])->assertForbidden();
});

it('keeps one default and replaces stages in order', function () {
    actingAsRole('manager', PIPELINE_ALL);

    $first = $this->postJson('/api/v1/pipelines', ['name' => 'A', 'stages' => [['name' => 'One'], ['name' => 'Two']]])
        ->assertSuccessful()->assertJsonPath('data.is_default', true)->json('data');
    $second = $this->postJson('/api/v1/pipelines', ['name' => 'B', 'is_default' => true, 'stages' => [['name' => 'X']]])->json('data.id');

    expect(Pipeline::where('is_default', true)->pluck('id')->all())->toBe([$second]);

    $this->patchJson("/api/v1/pipelines/{$first['id']}", ['stages' => [['name' => 'New'], ['id' => $first['stages'][1]['id'], 'name' => 'Two']]])
        ->assertOk()->assertJsonCount(2, 'data.stages')->assertJsonPath('data.stages.0.name', 'New')->assertJsonPath('data.stages.1.id', $first['stages'][1]['id']);
});

it('protects stages and pipelines that are in use', function () {
    actingAsRole('manager', PIPELINE_ALL);
    $this->seed(PipelineModuleSeeder::class);
    $default = Pipeline::firstOrFail();
    $other = $this->postJson('/api/v1/pipelines', ['name' => 'B', 'stages' => [['name' => 'X'], ['name' => 'Y']]])->json('data');
    Deal::create(['title' => 'D', 'pipeline_id' => $other['id'], 'stage_id' => $other['stages'][0]['id']]);

    $this->patchJson("/api/v1/pipelines/{$other['id']}", ['stages' => [['id' => $other['stages'][1]['id'], 'name' => 'Y']]])->assertUnprocessable();
    $this->patchJson("/api/v1/pipelines/{$other['id']}", ['stages' => [['id' => $default->stages()->value('id'), 'name' => 'Stolen']]])->assertUnprocessable();
    $this->patchJson("/api/v1/pipelines/{$default->id}", ['is_default' => false])->assertUnprocessable();
    $this->deleteJson("/api/v1/pipelines/{$other['id']}")->assertUnprocessable();
    $this->deleteJson("/api/v1/pipelines/{$default->id}")->assertUnprocessable();
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', PIPELINE_ALL);

    $this->postJson('/api/v1/pipelines', ['name' => '', 'stages' => []])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name', 'stages']]]);
});

it('seeds its menu entry and first pipeline idempotently', function () {
    $this->seed(PipelineModuleSeeder::class);
    $this->seed(PipelineModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'pipelines.view')->count())->toBe(1)
        ->and(Pipeline::count())->toBe(1);
});
