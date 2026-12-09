<?php

use App\Models\AuditLog;
use App\Models\Tag;
use Database\Seeders\TagModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/tags')->assertUnauthorized();
    $this->postJson('/api/v1/tags', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Tag::create(['name' => 'A']);

    $this->getJson('/api/v1/tags')->assertForbidden();
    $this->getJson("/api/v1/tags/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/tags', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/tags/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/tags/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['tags.view', 'tags.create', 'tags.update', 'tags.delete']);

    $id = $this->postJson('/api/v1/tags', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/tags')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/tags/{$id}")->assertOk();
    $this->patchJson("/api/v1/tags/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/tags/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Tag')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['tags.create']);

    $this->postJson('/api/v1/tags', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(TagModuleSeeder::class);
    $this->seed(TagModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'tags.view')->count())->toBe(1);
});
