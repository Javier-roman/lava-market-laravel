<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'mailgun' => [
        'domain'   => env('MAILGUN_DOMAIN'),
        'secret'   => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe — LAVA_MARKET Payment Gateway
    |--------------------------------------------------------------------------
    |
    | key:            Clave pública (pk_test_* / pk_live_*) — expuesta al frontend
    | secret:         Clave secreta (sk_test_* / sk_live_*) — NUNCA al frontend
    | webhook_secret: Secreto del endpoint webhook (whsec_*) — solo en backend
    |
    | Para obtener el webhook_secret en desarrollo:
    |   stripe listen --forward-to localhost:8000/stripe/webhook
    |   (el CLI imprime el whsec_... al arrancar)
    |
    */
    'stripe' => [
        'key'            => env('STRIPE_KEY'),
        'secret'         => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
