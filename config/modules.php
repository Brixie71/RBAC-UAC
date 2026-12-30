<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Post-Login Module Launcher
    |--------------------------------------------------------------------------
    |
    | Modules are shown as cards on /portal after sign-in. Each entry supports:
    | - name, description, icon (SVG path data), initials, accent, order
    | - enabled (bool)
    | - target: "route" (internal named route) or "url" (http/https URL)
    | - open_in_new_tab (bool)
    | - access rule:
    |     ['type' => 'any']
    |     ['type' => 'permission', 'table' => 'Home.php', 'bit' => 'view']
    |     ['type' => 'system', 'system_code' => 'UAC']
    |
    | Adding a future Laravel system only requires a new entry here.
    |
    */

    'modules' => [

        'uac' => [
            'name' => 'UAC',
            'description' => 'Manage users, access levels, roles, audit logs, notifications, and system settings.',
            'route' => 'view.Home.php',
            'icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
            'initials' => 'UAC',
            'accent' => 'indigo',
            'order' => 10,
            'enabled' => true,
            'open_in_new_tab' => false,
            'access' => [
                'type' => 'permission',
                'table' => 'Home.php',
                'bit' => 'view',
            ],
        ],

    ],

];
