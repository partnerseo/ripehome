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

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'netgsm' => [
        'username' => env('NETGSM_USERNAME', ''),
        'password' => env('NETGSM_PASSWORD', ''),
        'header'   => env('NETGSM_HEADER', 'RIPEHOME'),
    ],

    // Yapay zeka sohbet botu (web sitesi) — Claude API
    'chatbot' => [
        'enabled'    => env('CHATBOT_ENABLED', true),
        'api_key'    => env('ANTHROPIC_API_KEY'),
        'model'      => env('CHATBOT_MODEL', 'claude-opus-5-5'),
        'effort'     => env('CHATBOT_EFFORT', 'low'),
        'max_tokens' => (int) env('CHATBOT_MAX_TOKENS', 4000),
    ],

];
