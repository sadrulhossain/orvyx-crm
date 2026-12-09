<?php

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\ActivityModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/activities')->assertUnauthorized();
    $this->postJson('/api/v1/activities', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Activity::create(['type' => 'note', 'subject' => 'A']);

    $this->getJson('/api/v1/activities')->assertForbidden();
    $this->getJson("/api/v1/activities/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/activities', ['type' => 'note', 'subject' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/activities/{$item->id}", ['subject' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/activities/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['activities.view', 'activities.create', 'activities.update', 'activities.delete']);

    $id = $this->postJson('/api/v1/activities', ['type' => 'call', 'subject' => 'First'])->assertSuccessful()->assertJsonPath('data.subject', 'First')->json('data.id');
    $this->getJson('/api/v1/activities')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/activities/{$id}")->assertOk();
    $this->patchJson("/api/v1/activities/{$id}", ['subject' => 'Second'])->assertOk()->assertJsonPath('data.subject', 'Second');
    $this->deleteJson("/api/v1/activities/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Activity')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['activities.create']);

    $this->postJson('/api/v1/activities', ['type' => 'dance', 'subject' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['type', 'subject']]]);
    $this->postJson('/api/v1/activities', ['type' => 'note', 'subject' => 'x', 'related_type' => 'lead'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['related_id']]]);
});

it('completes and reopens a task', function () {
    actingAsRole('rep', ['activities.view', 'activities.create', 'activities.update']);

    $id = $this->postJson('/api/v1/activities', ['type' => 'task', 'subject' => 'Call back', 'due_at' => now()->subDay()->toIso8601String()])
        ->assertJsonPath('data.completed', false)->assertJsonPath('data.overdue', true)->json('data.id');

    $this->patchJson("/api/v1/activities/{$id}", ['completed' => true])->assertJsonPath('data.completed', true)->assertJsonPath('data.overdue', false);
    $this->patchJson("/api/v1/activities/{$id}", ['completed' => false])->assertJsonPath('data.completed', false);
});

it('shows a record timeline and filters my open tasks', function () {
    $user = actingAsRole('rep', ['activities.view', 'activities.create', 'leads.view', 'leads.view_all']);
    $lead = Lead::create(['name' => 'L']);

    $this->postJson('/api/v1/activities', ['type' => 'note', 'subject' => 'On lead', 'related_type' => 'lead', 'related_id' => $lead->id])->assertCreated();
    $this->postJson('/api/v1/activities', ['type' => 'task', 'subject' => 'Open task'])->assertCreated();
    $this->postJson('/api/v1/activities', ['type' => 'task', 'subject' => 'Done task', 'completed' => true])->assertCreated();

    $this->getJson("/api/v1/activities?related_type=lead&related_id={$lead->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'On lead');
    $this->getJson("/api/v1/activities?type=task&state=open&owner_id={$user->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'Open task');
});

it('limits a user without view_all to their own activities and records they may see', function () {
    $user = actingAsRole('rep', ['activities.view', 'activities.create', 'activities.update', 'leads.view']);
    $other = User::factory()->create();
    $theirs = Lead::create(['name' => 'Theirs', 'owner_id' => $other->id]);
    $foreign = Activity::create(['type' => 'note', 'subject' => 'Not mine', 'owner_id' => $other->id]);
    Activity::create(['type' => 'note', 'subject' => 'Mine', 'owner_id' => $user->id]);

    $this->getJson('/api/v1/activities')->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'Mine');
    $this->getJson("/api/v1/activities/{$foreign->id}")->assertForbidden();
    $this->patchJson("/api/v1/activities/{$foreign->id}", ['subject' => 'x'])->assertForbidden();
    $this->postJson('/api/v1/activities', ['type' => 'note', 'subject' => 'x', 'owner_id' => $other->id])->assertUnprocessable();
    $this->postJson('/api/v1/activities', ['type' => 'note', 'subject' => 'x', 'related_type' => 'lead', 'related_id' => $theirs->id])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['related_id']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(ActivityModuleSeeder::class);
    $this->seed(ActivityModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'activities.view')->count())->toBe(1);
});
