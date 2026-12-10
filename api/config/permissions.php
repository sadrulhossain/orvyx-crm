<?php

/*
|--------------------------------------------------------------------------
| Permissions
|--------------------------------------------------------------------------
|
| The only place permissions are declared: module => [action => label]. The
| name is "<module>.<action>". Apply with `php artisan permissions:sync`
| (module seeders run it too). Every admin route must be guarded by one.
|
*/

/* Every CRM permission: what an admin and a sales manager get. */
$sales = ['companies.view_all', 'contacts.view_all', 'leads.view_all', 'deals.view_all', 'activities.view_all', 'email_logs.view_all', 'email_logs.view', 'email_logs.create'];

foreach (['companies', 'contacts', 'leads', 'deals', 'pipelines', 'tags', 'activities', 'email_templates'] as $module) {
    foreach (['view', 'create', 'update', 'delete'] as $action) {
        $sales[] = "{$module}.{$action}";
    }
}

return [

    'modules' => [
        'dashboard' => [
            'view' => 'View the dashboard',
        ],
        'reports' => [
            'view' => 'View reports (own records, or everyone\'s with the view_all permissions)',
        ],
        'users' => [
            'view' => 'View users and their sessions',
            'create' => 'Create users',
            'update' => 'Edit, suspend and sign out users',
            'delete' => 'Delete users',
        ],
        'roles' => [
            'view' => 'View roles and permissions',
            'create' => 'Create roles',
            'update' => 'Edit roles and their permissions',
            'delete' => 'Delete roles',
        ],
        'menus' => [
            'view' => 'View the menu tree',
            'create' => 'Add custom menu entries',
            'update' => 'Edit and reorder menus',
            'delete' => 'Delete custom menu entries',
        ],
        'settings' => [
            'view' => 'View settings',
            'update' => 'Edit settings',
        ],
        'audit' => [
            'view' => 'View the audit log',
        ],
        'notification_templates' => [
            'view' => 'View notification templates',
            'update' => 'Edit notification templates',
        ],
        'companies' => [
            'view' => 'View Companies',
            'create' => 'Create Companies',
            'update' => 'Edit Companies',
            'delete' => 'Delete Companies',
            'view_all' => 'See and assign every company, not only own ones',
        ],
        'contacts' => [
            'view' => 'View Contacts',
            'create' => 'Create Contacts',
            'update' => 'Edit Contacts',
            'delete' => 'Delete Contacts',
            'view_all' => 'See and assign every contact, not only own ones',
        ],
        'leads' => [
            'view' => 'View Leads',
            'create' => 'Create Leads',
            'update' => 'Edit Leads',
            'delete' => 'Delete Leads',
            'view_all' => 'See and assign every lead, not only own ones',
        ],
        'pipelines' => [
            'view' => 'View Pipelines',
            'create' => 'Create Pipelines',
            'update' => 'Edit Pipelines',
            'delete' => 'Delete Pipelines',
        ],
        'deals' => [
            'view' => 'View Deals',
            'create' => 'Create Deals',
            'update' => 'Edit Deals',
            'delete' => 'Delete Deals',
            'view_all' => 'See and assign every deal, not only own ones',
        ],
        'tags' => [
            'view' => 'View Tags',
            'create' => 'Create Tags',
            'update' => 'Edit Tags',
            'delete' => 'Delete Tags',
        ],
        'activities' => [
            'view' => 'View activities',
            'create' => 'Log activities and tasks',
            'update' => 'Edit activities and complete tasks',
            'delete' => 'Delete activities',
            'view_all' => 'See and assign every activity, not only own ones',
        ],
        'email_templates' => [
            'view' => 'View email templates',
            'create' => 'Create email templates',
            'update' => 'Edit email templates',
            'delete' => 'Delete email templates',
        ],
        'email_logs' => [
            'view' => 'View sent emails',
            'create' => 'Send emails to contacts and leads',
            'view_all' => 'See every sent email, not only own ones',
        ],
        // <make:module permissions> new modules are added above this line
    ],

    /*
    | Role => permissions granted when seeding (additive, never revokes). Access
    | management is not granted to `admin`: only the superadmin manages it until
    | a role is given those permissions.
    */
    'grants' => [
        'admin' => ['dashboard.view', 'reports.view', 'settings.view', 'settings.update', ...$sales],
        'sales_manager' => ['dashboard.view', 'reports.view', ...$sales],
        'sales_rep' => [
            'dashboard.view', 'reports.view',
            'companies.view', 'companies.create', 'companies.update',
            'contacts.view', 'contacts.create', 'contacts.update',
            'leads.view', 'leads.create', 'leads.update',
            'deals.view', 'deals.create', 'deals.update',
            'pipelines.view', 'tags.view',
            'activities.view', 'activities.create', 'activities.update', 'activities.delete',
            'email_templates.view', 'email_logs.view', 'email_logs.create',
        ],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin', 'sales_manager', 'sales_rep'],

];
