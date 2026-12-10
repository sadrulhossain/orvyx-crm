<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entries. */
class ReportModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Reports', 'permission' => 'reports.view', 'path' => '/reports', 'icon' => 'chart', 'sort' => 60],
                ['title' => 'Duplicates', 'permission' => 'contacts.update', 'path' => '/duplicates', 'icon' => 'users', 'sort' => 70],
            ]],
        ];
    }
}
