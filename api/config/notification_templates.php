<?php

/*
|--------------------------------------------------------------------------
| Notification templates
|--------------------------------------------------------------------------
|
| The code decides which notifications exist: key => defaults. Seeding copies each into the
| notification_templates table, where wording and channels are edited in the admin. {name} style
| placeholders are replaced with the data passed to App\Support\Notify::send().
|
*/

return [

    'account.password_changed' => [
        'subject' => 'Your password was changed',
        'body' => 'Hello {name}, an administrator changed your password. If you did not expect this, contact your administrator.',
        'in_app' => true,
        'email' => true,
    ],

    'activity.task_due' => [
        'subject' => 'Task due: {subject}',
        'body' => 'Hello {name}, your task "{subject}" is due {due}.',
        'in_app' => true,
        'email' => true,
    ],

];
