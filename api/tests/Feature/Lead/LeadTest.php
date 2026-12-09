<?php

use App\Models\AuditLog;
use App\Models\Lead;
use Database\Seeders\LeadModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/leads')->assertUnauthorized();
    $this->postJson('/api/v1/leads', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Lead::create(['name' => 'A']);

    $this->getJson('/api/v1/leads')->assertForbidden();
    $this->getJson("/api/v1/leads/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/leads', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/leads/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/leads/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['leads.view', 'leads.create', 'leads.update', 'leads.delete']);

    $id = $this->postJson('/api/v1/leads', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/leads')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/leads/{$id}")->assertOk();
    $this->patchJson("/api/v1/leads/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/leads/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Lead')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['leads.create']);

    $this->postJson('/api/v1/leads', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(LeadModuleSeeder::class);
    $this->seed(LeadModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'leads.view')->count())->toBe(1);
});
