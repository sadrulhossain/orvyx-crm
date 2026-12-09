<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class ContactModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Contacts', 'permission' => 'contacts.view', 'path' => '/contacts', 'icon' => 'list', 'sort' => 30],
            ]],
        ];
    }
}
