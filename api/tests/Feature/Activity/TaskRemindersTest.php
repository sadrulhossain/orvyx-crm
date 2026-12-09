<?php

use App\Models\Activity;
use App\Models\User;
use App\Notifications\TemplateNotification;
use Illuminate\Support\Facades\Notification;

it('reminds the owner of a task due within a day, once', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $due = Activity::create(['type' => 'task', 'subject' => 'Soon', 'due_at' => now()->addHours(3), 'owner_id' => $owner->id]);
    Activity::create(['type' => 'task', 'subject' => 'Later', 'due_at' => now()->addDays(5), 'owner_id' => $owner->id]);
    Activity::create(['type' => 'task', 'subject' => 'Done', 'due_at' => now()->subDay(), 'completed_at' => now(), 'owner_id' => $owner->id]);
    Activity::create(['type' => 'note', 'subject' => 'Note', 'due_at' => now()->subDay(), 'owner_id' => $owner->id]);

    $this->artisan('crm:task-reminders')->assertSuccessful();
    $this->artisan('crm:task-reminders')->assertSuccessful();

    Notification::assertSentToTimes($owner, TemplateNotification::class, 1);
    expect($due->fresh()->reminded_at)->not->toBeNull();
});

it('reminds again after the due date changes', function () {
    Notification::fake();
    $owner = actingAsRole('rep', ['activities.view', 'activities.update']);
    $task = Activity::create(['type' => 'task', 'subject' => 'Soon', 'due_at' => now()->addHour(), 'owner_id' => $owner->id]);

    $this->artisan('crm:task-reminders');
    $this->patchJson("/api/v1/activities/{$task->id}", ['due_at' => now()->addHours(2)->toIso8601String()])->assertOk();
    $this->artisan('crm:task-reminders');

    Notification::assertSentToTimes($owner, TemplateNotification::class, 2);
});
