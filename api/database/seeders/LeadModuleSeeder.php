<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class LeadModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Leads', 'permission' => 'leads.view', 'path' => '/leads', 'icon' => 'list', 'sort' => 10],
            ]],
        ];
    }
}
