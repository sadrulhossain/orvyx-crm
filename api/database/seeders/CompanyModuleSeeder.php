<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class CompanyModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Companies', 'permission' => 'companies.view', 'path' => '/companies', 'icon' => 'list', 'sort' => 40],
            ]],
        ];
    }
}
