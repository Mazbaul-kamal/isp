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
                'order' => 0,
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

    'network' => [
        'name' => 'Network',
        'toggleable' => false,
        'permissions' => [
            'routers.view' => 'View routers and IP pools',
            'routers.manage' => 'Add, edit and delete routers and IP pools',
            'zones.view' => 'View zones and network equipment',
            'zones.manage' => 'Manage zones and network equipment',
            'packages.view' => 'View packages',
            'packages.manage' => 'Manage packages',
        ],
        'navigation' => [
            [
                'group' => 'Network',
                'order' => 40,
                'items' => [
                    ['label' => 'Routers', 'route' => 'routers.index', 'active' => 'routers.*', 'icon' => 'router', 'permission' => 'routers.view'],
                    ['label' => 'Zones & Areas', 'route' => 'zones.index', 'active' => 'zones.*', 'icon' => 'geo-alt', 'permission' => 'zones.view'],
                    ['label' => 'POP, OLT & Boxes', 'route' => 'nodes.index', 'active' => 'nodes.*', 'icon' => 'diagram-3', 'permission' => 'zones.view'],
                    ['label' => 'Packages', 'route' => 'packages.index', 'active' => 'packages.*', 'icon' => 'speedometer', 'permission' => 'packages.view'],
                    ['label' => 'IP Pools', 'route' => 'pools.index', 'active' => 'pools.*', 'icon' => 'hdd-network', 'permission' => 'routers.view'],
                ],
            ],
        ],
    ],

    'subscribers' => [
        'name' => 'Subscribers',
        'toggleable' => false,
        'permissions' => [
            'subscribers.view' => 'View subscribers',
            'subscribers.create' => 'Add subscribers',
            'subscribers.update' => 'Edit subscribers',
            'subscribers.delete' => 'Delete subscribers',
            'subscribers.status' => 'Activate, suspend and terminate subscribers',
            'subscribers.package' => 'Change subscriber packages',
            'subscribers.kyc' => 'View NID and documents',
            'subscribers.import' => 'Import subscribers (Excel and router)',
            'subscribers.sync' => 'Sync subscribers to routers',
            'connections.view' => 'View new connection requests',
            'connections.manage' => 'Manage new connection requests',
        ],
        'navigation' => [
            [
                'group' => 'Customers',
                'order' => 10,
                'items' => [
                    ['label' => 'Subscribers', 'route' => 'subscribers.index', 'active' => 'subscribers.*', 'icon' => 'people-fill', 'permission' => 'subscribers.view'],
                    ['label' => 'New Connections', 'route' => 'connections.index', 'active' => 'connections.*', 'icon' => 'plug', 'permission' => 'connections.view'],
                    ['label' => 'Import', 'route' => 'subscriber-imports.create', 'active' => 'subscriber-imports.*', 'icon' => 'cloud-upload', 'permission' => 'subscribers.import'],
                    ['label' => 'Router Sync Log', 'route' => 'sync-logs.index', 'active' => 'sync-logs.*', 'icon' => 'arrow-repeat', 'permission' => 'subscribers.sync'],
                ],
            ],
        ],
    ],

    'billing' => [
        'name' => 'Billing',
        'toggleable' => false,
        'permissions' => [
            'billing.view' => 'View invoices and subscriber ledgers',
            'billing.generate' => 'Generate invoices and run billing',
            'billing.void' => 'Cancel invoices',
            'billing.charges' => 'Add one-off charges',
            'payments.view' => 'View payments',
            'payments.collect' => 'Receive payments',
            'payments.void' => 'Cancel payments',
            'payments.verify' => 'Verify bKash, Nagad, Rocket and bank payments',
            'payments.reconcile' => 'Receive cash from collectors',
        ],
        'navigation' => [
            [
                'group' => 'Billing',
                'order' => 20,
                'items' => [
                    ['label' => 'Invoices', 'route' => 'invoices.index', 'active' => 'invoices.*', 'icon' => 'receipt', 'permission' => 'billing.view'],
                    ['label' => 'Payments', 'route' => 'payments.index', 'active' => 'payments.index', 'icon' => 'cash-coin', 'permission' => 'payments.view'],
                    ['label' => 'Verify Payments', 'route' => 'payments.verification', 'active' => 'payments.verification', 'icon' => 'patch-check', 'permission' => 'payments.verify'],
                    ['label' => 'Cash Submissions', 'route' => 'submissions.index', 'active' => 'submissions.*', 'icon' => 'safe', 'permission' => 'payments.reconcile'],
                    ['label' => 'Billing Runs', 'route' => 'billing-runs.index', 'active' => 'billing-runs.*', 'icon' => 'calendar-check', 'permission' => 'billing.generate'],
                ],
            ],
        ],
    ],

    'collector' => [
        'name' => 'Collector app',
        'toggleable' => true,
        'permissions' => [],
        'navigation' => [
            [
                'group' => 'Billing',
                'order' => 20,
                'items' => [
                    ['label' => 'Collector App', 'route' => 'collector.home', 'active' => 'collector.*', 'icon' => 'phone', 'permission' => 'payments.collect'],
                ],
            ],
        ],
    ],

    'resellers' => [
        'name' => 'Resellers',
        'toggleable' => true,
        'permissions' => [
            'resellers.view' => 'View resellers and their statements',
            'resellers.manage' => 'Add, edit and delete resellers and their prices',
            'resellers.recharge' => 'Recharge and adjust reseller balances',
            'reseller.panel' => 'Use the reseller panel (reseller logins)',
        ],
        'navigation' => [
            [
                'group' => 'Customers',
                'order' => 10,
                'items' => [
                    ['label' => 'Resellers', 'route' => 'resellers.index', 'active' => 'resellers.*', 'icon' => 'shop', 'permission' => 'resellers.view'],
                ],
            ],
            [
                'group' => 'Reseller Panel',
                'order' => 5,
                'items' => [
                    ['label' => 'Overview', 'route' => 'reseller.home', 'icon' => 'speedometer2', 'permission' => 'reseller.panel', 'reseller' => true],
                    ['label' => 'My Subscribers', 'route' => 'reseller.subscribers.index', 'active' => 'reseller.subscribers.*', 'icon' => 'people-fill', 'permission' => 'reseller.panel', 'reseller' => true],
                    ['label' => 'Price List', 'route' => 'reseller.prices', 'icon' => 'tags', 'permission' => 'reseller.panel', 'reseller' => true],
                    ['label' => 'Statement', 'route' => 'reseller.statement', 'icon' => 'journal-text', 'permission' => 'reseller.panel', 'reseller' => true],
                ],
            ],
        ],
    ],

    'support' => [
        'name' => 'Support & field service',
        'toggleable' => true,
        'permissions' => [
            'tickets.view' => 'View tickets',
            'tickets.create' => 'Open tickets',
            'tickets.update' => 'Add notes and change ticket status',
            'tickets.assign' => 'Assign tickets to staff',
            'tickets.delete' => 'Delete tickets',
            'tickets.categories' => 'Manage ticket categories and SLA',
            'outages.manage' => 'Announce and close zone outages',
        ],
        'navigation' => [
            [
                'group' => 'Support',
                'order' => 30,
                'items' => [
                    ['label' => 'Tickets', 'route' => 'tickets.index', 'active' => 'tickets.*', 'icon' => 'headset', 'permission' => 'tickets.view'],
                    ['label' => 'Outages', 'route' => 'outages.index', 'active' => 'outages.*', 'icon' => 'cone-striped', 'permission' => 'tickets.view'],
                    ['label' => 'Ticket Categories', 'route' => 'ticket-categories.index', 'active' => 'ticket-categories.*', 'icon' => 'tags', 'permission' => 'tickets.categories'],
                ],
            ],
        ],
    ],

    'reports' => [
        'name' => 'Reports',
        'toggleable' => true,
        'permissions' => ['reports.view' => 'View operational reports'],
        'navigation' => [[
            'group' => 'Overview', 'order' => 0,
            'items' => [['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'icon' => 'bar-chart-line', 'permission' => 'reports.view']],
        ]],
    ],

    'accounts' => [
        'name' => 'Accounts & HR',
        'toggleable' => true,
        'permissions' => [
            'accounts.view' => 'View account books and profit and loss',
            'accounts.manage' => 'Manage books and post transactions',
            'payroll.view' => 'View employees and payroll',
            'payroll.manage' => 'Manage employees and pay salaries',
        ],
        'navigation' => [[
            'group' => 'Accounts & HR', 'order' => 38,
            'items' => [
                ['label' => 'Account books', 'route' => 'accounts.books', 'icon' => 'bank', 'permission' => 'accounts.view'],
                ['label' => 'Transactions', 'route' => 'accounts.ledger', 'icon' => 'journal-text', 'permission' => 'accounts.view'],
                ['label' => 'Profit and loss by zone', 'route' => 'accounts.profit', 'icon' => 'bar-chart', 'permission' => 'accounts.view'],
                ['label' => 'Employees', 'route' => 'accounts.employees', 'icon' => 'person-badge', 'permission' => 'payroll.view'],
                ['label' => 'Payroll', 'route' => 'accounts.payroll', 'icon' => 'cash-stack', 'permission' => 'payroll.view'],
            ],
        ]],
    ],

    'inventory' => [
        'name' => 'Inventory',
        'toggleable' => true,
        'permissions' => [
            'inventory.view' => 'View stock, serials and the stock ledger',
            'inventory.manage' => 'Add, edit and delete inventory items',
            'inventory.stock' => 'Stock in, stock out and repaired units',
            'inventory.issue' => 'Issue stock to technicians or subscribers and take returns',
            'inventory.use' => 'Carry stock and install it from the technician app',
        ],
        'navigation' => [
            [
                'group' => 'Inventory',
                'order' => 35,
                'items' => [
                    ['label' => 'Items & stock', 'route' => 'inventory.items.index', 'active' => 'inventory.items.*', 'icon' => 'box-seam', 'permission' => 'inventory.view'],
                    ['label' => 'Stock ledger', 'route' => 'inventory.movements.index', 'active' => 'inventory.movements.*', 'icon' => 'journal-text', 'permission' => 'inventory.view'],
                    ['label' => 'Serial numbers', 'route' => 'inventory.serials.index', 'active' => 'inventory.serials.*', 'icon' => 'upc-scan', 'permission' => 'inventory.view'],
                    ['label' => 'Technician stock', 'route' => 'inventory.holdings', 'active' => 'inventory.holdings', 'icon' => 'person-badge', 'permission' => 'inventory.view'],
                ],
            ],
        ],
    ],

    'portal' => [
        'name' => 'Self-care portal',
        'toggleable' => true,
        'permissions' => [],
        'navigation' => [
            [
                'group' => 'Customers',
                'order' => 10,
                'items' => [
                    ['label' => 'Package requests', 'route' => 'package-requests.index', 'active' => 'package-requests.*', 'icon' => 'arrow-up-circle', 'permission' => 'subscribers.package'],
                ],
            ],
        ],
    ],

    'technician' => [
        'name' => 'Technician app',
        'toggleable' => true,
        'permissions' => [],
        'navigation' => [
            [
                'group' => 'Support',
                'order' => 30,
                'items' => [
                    ['label' => 'Technician App', 'route' => 'technician.home', 'active' => 'technician.*', 'icon' => 'phone', 'permission' => 'tickets.update'],
                ],
            ],
        ],
    ],

];
