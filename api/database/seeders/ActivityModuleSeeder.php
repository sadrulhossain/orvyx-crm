<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class ActivityModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Activities', 'permission' => 'activities.view', 'path' => '/activities', 'icon' => 'list', 'sort' => 20],
            ]],
        ];
    }
}
