<?php

use App\Models\AuditLog;
use App\Models\Contact;
use Database\Seeders\ContactModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/contacts')->assertUnauthorized();
    $this->postJson('/api/v1/contacts', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Contact::create(['name' => 'A']);

    $this->getJson('/api/v1/contacts')->assertForbidden();
    $this->getJson("/api/v1/contacts/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/contacts', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/contacts/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/contacts/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['contacts.view', 'contacts.create', 'contacts.update', 'contacts.delete']);

    $id = $this->postJson('/api/v1/contacts', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/contacts')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/contacts/{$id}")->assertOk();
    $this->patchJson("/api/v1/contacts/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/contacts/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Contact')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['contacts.create']);

    $this->postJson('/api/v1/contacts', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(ContactModuleSeeder::class);
    $this->seed(ContactModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'contacts.view')->count())->toBe(1);
});
