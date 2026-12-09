<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class DealModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Deals', 'permission' => 'deals.view', 'path' => '/deals', 'icon' => 'list', 'sort' => 20],
            ]],
        ];
    }
}
