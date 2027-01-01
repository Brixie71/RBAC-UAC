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
    | Two-factor authentication uses TOTP (RFC 6238) with single-use
    | recovery codes. It is disabled by default. When enabled, users with a
    | confirmed authenticator must pass the challenge before login completes;
    | forced mode routes users without a confirmed authenticator to setup.
    |
    */

    'two_factor' => [
        'enabled' => (bool) env('UAC_TWO_FACTOR_ENABLED', false),
        'forced' => (bool) env('UAC_TWO_FACTOR_FORCED', true),
        'issuer' => env('UAC_TWO_FACTOR_ISSUER', env('APP_NAME', 'UAC')),
        'code_length' => 6,
        'period' => 30,
        'window' => 1,
        'backup_code_count' => 10,
        'backup_code_length' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Verification
    |--------------------------------------------------------------------------
    |
    | This is the environment-level master switch for the account creation
    | and email verification suite. The runtime toggle lives in system
    | settings; both must be enabled for the feature to be active.
    |
    */

    'email_verification' => [
        'enabled' => (bool) env('UAC_EMAIL_VERIFICATION_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Blood Sidecar
    |--------------------------------------------------------------------------
    |
    | Gates the stateless Blood sidecar client. When disabled, the client runs
    | the equivalent fanout and filter logic in PHP.
    |
    */

    'blood' => [
        'enabled' => (bool) env('UAC_BLOOD_ENABLED', false),
    ],

];
