<?php

// Single switch for every services.stripe.* credential below — flips the
// whole app between the test-mode and live-mode Stripe keys/webhook/prices
// at once (STRIPE_MODE=test|live in .env), instead of hand-editing each
// STRIPE_* var when moving between them.
$stripeLiveMode = env('STRIPE_MODE', 'test') === 'live';

return [

    'admin_api_key' => env('ADMIN_API_KEY'),

    'binom' => [
        'api_key' => env('BINOM_API_KEY'),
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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'partner_api_key' => [
        'enabled' => env('PARTNER_API_KEY_AUTH_ENABLED', true),
    ],

    'lumora_api_key' => [
        'enabled' => env('LUMORA_API_KEY_AUTH_ENABLED', true),
    ],

    'stripe' => [
        'mode' => $stripeLiveMode ? 'live' : 'test',
        'key' => $stripeLiveMode ? env('STRIPE_KEY_LIVE') : env('STRIPE_KEY_TEST'),
        'secret' => $stripeLiveMode ? env('STRIPE_SECRET_LIVE') : env('STRIPE_SECRET_TEST'),
        'webhook_secret' => $stripeLiveMode ? env('STRIPE_WEBHOOK_SECRET_LIVE') : env('STRIPE_WEBHOOK_SECRET_TEST'),
        // Stripe's test-mode and live-mode webhook endpoints are both
        // permanently registered against this same URL — STRIPE_MODE only
        // decides which mode OUR OWN outgoing calls (Checkout, Payment
        // Links) use, it does not stop Stripe delivering the other mode's
        // events here too. handleStripeWebhook() needs both secrets on hand
        // to verify whichever mode a given request actually is, regardless
        // of which one is "active" — see the same-account webhook_secret_*
        // pair below and secret_test/secret_live for the matching API keys.
        'webhook_secret_test' => env('STRIPE_WEBHOOK_SECRET_TEST'),
        'webhook_secret_live' => env('STRIPE_WEBHOOK_SECRET_LIVE'),
        'secret_test' => env('STRIPE_SECRET_TEST'),
        'secret_live' => env('STRIPE_SECRET_LIVE'),
        'price_id' => $stripeLiveMode ? env('STRIPE_PRICE_ID_LIVE') : env('STRIPE_PRICE_ID_TEST'),
        'price_id_trial' => $stripeLiveMode ? env('STRIPE_PRICE_ID_TRIAL_LIVE') : env('STRIPE_PRICE_ID_TRIAL_TEST'),
        // 'premium'-план (без триала) — Variant A, постоянно, $6/нед.
        'price_id_premium' => $stripeLiveMode ? env('STRIPE_PRICE_ID_PREMIUM_LIVE') : env('STRIPE_PRICE_ID_PREMIUM_TEST'),
        'trial_period_days' => env('STRIPE_TRIAL_PERIOD_DAYS', 7),
        'success_url' => env('STRIPE_SUCCESS_URL', 'https://lumora.com/payment/success'),
        'cancel_url' => env('STRIPE_CANCEL_URL', 'https://lumora.com/payment/cancel'),
    ],

];
