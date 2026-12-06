<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Local Authentication
    |--------------------------------------------------------------------------
    |
    | This option defines if the local authentication feature is enabled or not.
    |
    */

    'local_auth' => [
        'enabled' => env('SETTINGS_LOCAL_AUTH_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Vault Import
    |--------------------------------------------------------------------------
    |
    | This option defines the maximum total size of a vault archive once
    | unzipped, using the same format as php.ini (for example 512M or 2G).
    |
    */

    'import' => [
        'max_unzipped_size' => env('SETTINGS_IMPORT_MAX_UNZIPPED_SIZE', '1G'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo
    |--------------------------------------------------------------------------
    |
    | This option defines if the instance is a public demo, how many
    | minutes each demo account lives before it is deleted, and who hosts
    | the demo.
    |
    */

    'demo' => [
        'enabled' => env('SETTINGS_DEMO_ENABLED', false),
        'account_lifetime' => (int) env('SETTINGS_DEMO_ACCOUNT_LIFETIME', 60),
        'sponsor' => [
            'name' => env('SETTINGS_DEMO_SPONSOR_NAME'),
            'url' => env('SETTINGS_DEMO_SPONSOR_URL'),
            'logo' => env('SETTINGS_DEMO_SPONSOR_LOGO'),
        ],
    ],

];
