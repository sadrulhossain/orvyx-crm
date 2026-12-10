<?php

/*
|--------------------------------------------------------------------------
| Demo site
|--------------------------------------------------------------------------
|
| With DEMO_MODE on, the sign-in page lists the demo logins, the admin shows a
| "Sample data" notice and every response asks search engines not to index it.
| The demo users are created by `DemoSeeder`; DEMO_PASSWORD is their shared password
| (set it in api/.env, it is never committed). Leave DEMO_MODE off in production.
|
*/

return [
    'enabled' => (bool) env('DEMO_MODE', false),
    'password' => env('DEMO_PASSWORD'),

    /* Role => the demo login shown on the sign-in page. */
    'logins' => [
        ['role' => 'Admin', 'email' => 'demo.admin@example.test'],
        ['role' => 'Sales manager', 'email' => 'demo.manager@example.test'],
        ['role' => 'Sales rep', 'email' => 'demo.rep1@example.test'],
    ],
];
