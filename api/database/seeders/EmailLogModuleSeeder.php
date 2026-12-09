<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class EmailLogModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Sent emails', 'permission' => 'email_logs.view', 'path' => '/email-logs', 'icon' => 'list', 'sort' => 40],
            ]],
        ];
    }
}
