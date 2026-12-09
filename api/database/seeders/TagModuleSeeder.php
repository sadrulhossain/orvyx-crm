<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class TagModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Tags', 'permission' => 'tags.view', 'path' => '/tags', 'icon' => 'list', 'sort' => 60],
            ]],
        ];
    }
}
