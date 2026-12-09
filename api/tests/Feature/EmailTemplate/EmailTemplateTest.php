<?php

use App\Models\AuditLog;
use App\Models\EmailTemplate;
use Database\Seeders\EmailTemplateModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/email-templates')->assertUnauthorized();
    $this->postJson('/api/v1/email-templates', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = EmailTemplate::create(['name' => 'A', 'subject' => 'S', 'body' => 'B']);

    $this->getJson('/api/v1/email-templates')->assertForbidden();
    $this->getJson('/api/v1/email-templates/fields')->assertForbidden();
    $this->getJson("/api/v1/email-templates/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/email-templates', ['name' => 'B', 'subject' => 'S', 'body' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/email-templates/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/email-templates/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['email_templates.view', 'email_templates.create', 'email_templates.update', 'email_templates.delete']);
    $body = ['name' => 'Welcome', 'subject' => 'Hello {first_name}', 'body' => 'Hi {name} at {company}, {sender}'];

    $id = $this->postJson('/api/v1/email-templates', $body)->assertSuccessful()->assertJsonPath('data.name', 'Welcome')->json('data.id');
    $this->getJson('/api/v1/email-templates')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/email-templates/{$id}")->assertOk();
    $this->getJson('/api/v1/email-templates/fields')->assertOk()->assertJsonPath('data.0', 'name');
    $this->patchJson("/api/v1/email-templates/{$id}", ['name' => 'Renamed'])->assertOk()->assertJsonPath('data.name', 'Renamed');
    $this->deleteJson("/api/v1/email-templates/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'EmailTemplate')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys, unknown merge fields and duplicate names', function () {
    actingAsRole('manager', ['email_templates.create']);
    EmailTemplate::create(['name' => 'Taken', 'subject' => 'S', 'body' => 'B']);

    $this->postJson('/api/v1/email-templates', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name', 'subject', 'body']]]);
    $this->postJson('/api/v1/email-templates', ['name' => 'X', 'subject' => 'Hi {nickname}', 'body' => 'B'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['subject']]]);
    $this->postJson('/api/v1/email-templates', ['name' => 'Taken', 'subject' => 'S', 'body' => 'B'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(EmailTemplateModuleSeeder::class);
    $this->seed(EmailTemplateModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'email_templates.view')->count())->toBe(1);
});
