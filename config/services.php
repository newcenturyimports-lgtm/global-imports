<?php

return [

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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Quote requests open WhatsApp with this number as the recipient.
    // Digits only with country code, no "+" (e.g. 19132279959).
    'whatsapp' => [
        'number' => env('WHATSAPP_NUMBER', '19132279959'),
    ],

    // Photo studio: shop photos are sent to an image model through
    // OpenRouter and come back as clean product shots for approval.
    // Any OpenRouter model that takes and returns images will work.
    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'url' => env('OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
        'image_model' => env('OPENROUTER_IMAGE_MODEL', 'openai/gpt-5.4-image-2'),
        // Offered as alternatives on the photo page; the first is the default.
        'image_models' => array_values(array_unique(array_filter([
            env('OPENROUTER_IMAGE_MODEL', 'openai/gpt-5.4-image-2'),
            'openai/gpt-5.4-image-2',
            'google/gemini-3-pro-image',
            'google/gemini-3.1-flash-image',
        ]))),
        // Image models can take a minute or two.
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 180),
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STORE_CURRENCY', 'usd'),
        // Needs Stripe Tax switched on in the Stripe dashboard first;
        // until then Checkout charges no tax at all.
        'automatic_tax' => (bool) env('STRIPE_AUTOMATIC_TAX', false),
    ],

    // Local delivery by Uber courier. Delivery is offered at checkout only
    // when all three keys are set. Test and live keys are different pairs,
    // switched with "Switch to testing" on Uber Direct's Developer page.
    'uber_direct' => [
        'customer_id' => env('UBER_DIRECT_CUSTOMER_ID'),
        'client_id' => env('UBER_DIRECT_CLIENT_ID'),
        'client_secret' => env('UBER_DIRECT_CLIENT_SECRET'),
        // Developer page → Webhooks. Without it, staff refresh the status by hand.
        'webhook_secret' => env('UBER_DIRECT_WEBHOOK_SECRET'),
        // Test keys only: a simulated courier completes every delivery by itself.
        'robo_courier' => (bool) env('UBER_DIRECT_ROBO_COURIER', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
