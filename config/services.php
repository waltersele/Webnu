<?php

return [

    // Panel de reservas SHOOW (suite): las peticiones de mesa de la carta llegan allí.
    'shoow' => [
        'url' => env('SHOOW_URL', 'https://shoow.app'),
        // Secreto compartido con SHOOW (WEBNU_PARTNER_SECRET allí) para conectar en un clic.
        // Se puede poner también en /panel/ajustes → SHOOW.
        'partner_secret' => env('SHOOW_PARTNER_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'model' => App\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
    ],

    /*
    | OAuth outbound: TVPik redirige a /integrations/tvpik/connect
    */
    'tvpik_oauth' => [
        'allowed_redirect_uris' => array_values(array_filter(array_map('trim', explode(',', (string) env('TVPIK_ALLOWED_REDIRECT_URIS', ''))))),
    ],

];
