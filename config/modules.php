<?php

/*
|--------------------------------------------------------------------------
| Mkodex ISP Modules
|--------------------------------------------------------------------------
|
| Every module lives in app/Modules/{Name}. A module listed here registers
| its permissions, sidebar items and routes. Toggleable modules can be
| switched off from Settings → Modules; their routes and menus then disappear.
|
| Labels are English source strings, translated via lang/bn.json.
|
*/

return [

    'core' => [
        'name' => 'Core',
        'toggleable' => false,
        'permissions' => [
            'dashboard.view' => 'View dashboard',
            'users.view' => 'View staff users',
            'users.create' => 'Create staff users',
            'users.update' => 'Update staff users',
            'users.delete' => 'Delete staff users',
            'roles.view' => 'View roles',
            'roles.manage' => 'Create, update and delete roles',
            'settings.view' => 'View settings',
            'settings.update' => 'Update settings',
            'audit.view' => 'View audit log',
            'sms.send' => 'Send SMS',
        ],
        'navigation' => [
            [
                'group' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'speedometer2', 'permission' => 'dashboard.view'],
                ],
            ],
            [
                'group' => 'Administration',
                'order' => 100,
                'items' => [
                    ['label' => 'Staff Users', 'route' => 'users.index', 'active' => 'users.*', 'icon' => 'people', 'permission' => 'users.view'],
                    ['label' => 'Roles & Permissions', 'route' => 'roles.index', 'active' => 'roles.*', 'icon' => 'shield-lock', 'permission' => 'roles.view'],
                    ['label' => 'Settings', 'route' => 'settings.edit', 'active' => 'settings.*', 'icon' => 'gear', 'permission' => 'settings.view'],
                    ['label' => 'Audit Log', 'route' => 'audit.index', 'active' => 'audit.*', 'icon' => 'clock-history', 'permission' => 'audit.view'],
                    ['label' => 'About', 'route' => 'about', 'icon' => 'info-circle'],
                ],
            ],
        ],
    ],

];
