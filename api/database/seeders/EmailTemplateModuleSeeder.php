<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class EmailTemplateModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Email templates', 'permission' => 'email_templates.view', 'path' => '/email-templates', 'icon' => 'list', 'sort' => 30],
            ]],
        ];
    }
}
