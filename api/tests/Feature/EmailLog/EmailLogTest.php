<?php

use App\Models\Activity;
use App\Models\Contact;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\EmailLogModuleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

function template(): EmailTemplate
{
    return EmailTemplate::create(['name' => 'Hello', 'subject' => 'Hi {first_name}', 'body' => 'Dear {name} of {company}, from {sender}.']);
}

it('requires authentication', function () {
    $this->getJson('/api/v1/email-logs')->assertUnauthorized();
    $this->postJson('/api/v1/email-logs', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');

    $this->getJson('/api/v1/email-logs')->assertForbidden();
    $this->postJson('/api/v1/email-logs', [])->assertForbidden();
});

it('has no update or delete routes', function () {
    actingAsRole('manager', ['email_logs.view', 'email_logs.create']);
    $log = EmailLog::create(['related_type' => 'lead', 'related_id' => 1, 'to_email' => 'a@b.test', 'subject' => 's', 'body' => 'b', 'status' => 'sent']);

    $this->patchJson("/api/v1/email-logs/{$log->id}", [])->assertStatus(405);
    $this->deleteJson("/api/v1/email-logs/{$log->id}")->assertStatus(405);
});

it('sends the rendered template, logs it and adds an email activity', function () {
    Mail::fake();
    $user = actingAsRole('rep', ['email_logs.view', 'email_logs.create', 'contacts.view', 'contacts.view_all']);
    $contact = Contact::create(['name' => 'Ada Lovelace', 'email' => 'ada@example.test']);

    $this->postJson('/api/v1/email-logs', ['email_template_id' => template()->id, 'related_type' => 'contact', 'related_id' => $contact->id])
        ->assertCreated()
        ->assertJsonPath('data.status', 'sent')
        ->assertJsonPath('data.to_email', 'ada@example.test')
        ->assertJsonPath('data.subject', 'Hi Ada')
        ->assertJsonPath('data.body', "Dear Ada Lovelace of , from {$user->name}.");

    expect(Activity::where(['type' => 'email', 'related_type' => 'contact', 'related_id' => $contact->id])->count())->toBe(1);
    $this->getJson('/api/v1/email-logs')->assertJsonCount(1, 'data');
});

it('records a mailer failure as failed without an activity', function () {
    Mail::shouldReceive('raw')->andThrow(new RuntimeException('SMTP down'));
    actingAsRole('rep', ['email_logs.view', 'email_logs.create', 'leads.view', 'leads.view_all']);
    $lead = Lead::create(['name' => 'Bob', 'email' => 'bob@example.test']);

    $this->postJson('/api/v1/email-logs', ['email_template_id' => template()->id, 'related_type' => 'lead', 'related_id' => $lead->id])
        ->assertCreated()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error', 'SMTP down');

    expect(Activity::count())->toBe(0);
});

it('rejects a missing template, an unknown record, a record without email and one the user cannot see', function () {
    Mail::fake();
    actingAsRole('rep', ['email_logs.create', 'leads.view']);
    $noEmail = Lead::create(['name' => 'No mail']);
    $foreign = Lead::create(['name' => 'Foreign', 'email' => 'f@example.test', 'owner_id' => User::factory()->create()->id]);
    $ok = ['email_template_id' => template()->id, 'related_type' => 'lead'];

    $this->postJson('/api/v1/email-logs', [])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['email_template_id', 'related_type', 'related_id']]]);
    $this->postJson('/api/v1/email-logs', $ok + ['related_id' => 9999])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['related_id']]]);
    $this->postJson('/api/v1/email-logs', $ok + ['related_id' => $noEmail->id])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['related_id']]]);
    $this->postJson('/api/v1/email-logs', $ok + ['related_id' => $foreign->id])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['related_id']]]);
    Mail::assertNothingSent();
});

it('shows a user only the emails they sent unless they hold view_all', function () {
    $user = actingAsRole('rep', ['email_logs.view']);
    $row = ['related_type' => 'lead', 'related_id' => 1, 'to_email' => 'a@b.test', 'subject' => 's', 'body' => 'b', 'status' => 'sent'];
    EmailLog::create($row + ['owner_id' => $user->id]);
    $foreign = EmailLog::create($row + ['owner_id' => User::factory()->create()->id]);

    $this->getJson('/api/v1/email-logs')->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/email-logs/{$foreign->id}")->assertForbidden();
});

it('seeds its menu entry idempotently', function () {
    $this->seed(EmailLogModuleSeeder::class);
    $this->seed(EmailLogModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'email_logs.view')->count())->toBe(1);
});
