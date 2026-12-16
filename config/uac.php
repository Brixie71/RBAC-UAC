<?php

return [

    /*
    |--------------------------------------------------------------------------
    | UAC System Code
    |--------------------------------------------------------------------------
    |
    | Prefix prepended to permission table names, e.g. "{UAC}users".
    | It must match the system_code seeded in the systems table.
    |
    */

    'system_code' => env('UAC_SYSTEM_CODE', 'UAC'),

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Two-factor authentication is included in the architecture but disabled
    | until an authenticator implementation is approved. When enabled without
    | a configured challenge, login fails closed.
    |
    */

    'two_factor' => [
        'enabled' => (bool) env('UAC_TWO_FACTOR_ENABLED', false),
    ],

];
