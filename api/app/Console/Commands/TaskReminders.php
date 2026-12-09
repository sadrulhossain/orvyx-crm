<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Support\Notify;
use Illuminate\Console\Command;

/** Tells the owner of every open task that is due within a day (or overdue) once; a new due date resets it. */
class TaskReminders extends Command
{
    protected $signature = 'crm:task-reminders';

    protected $description = 'Notify the owners of tasks that are due soon';

    public function handle(): int
    {
        $sent = 0;

        Activity::query()
            ->with('owner')
            ->where('type', 'task')
            ->whereNull('completed_at')
            ->whereNull('reminded_at')
            ->whereNotNull('owner_id')
            ->where('due_at', '<=', now()->addDay())
            ->orderBy('id')
            ->each(function (Activity $task) use (&$sent): void {
                if ($task->owner === null || $task->owner->suspended_at !== null) {
                    return;
                }

                Notify::send([$task->owner], 'activity.task_due', [
                    'name' => $task->owner->name,
                    'subject' => $task->subject,
                    'due' => $task->due_at->toDayDateTimeString(),
                ], '/activities');
                $task->forceFill(['reminded_at' => now()])->saveQuietly();
                $sent++;
            });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
