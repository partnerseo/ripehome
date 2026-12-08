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

    // Instagram DM botu ve yorum otomasyonu (Instagram API with Instagram Login)
    'instagram' => [
        'enabled'      => env('INSTAGRAM_ENABLED', false),
        'account_id'   => env('INSTAGRAM_ACCOUNT_ID'),      // işletme hesabının IG ID'si
        'access_token' => env('INSTAGRAM_ACCESS_TOKEN'),    // uzun ömürlü Instagram kullanıcı token'ı
        'app_secret'   => env('INSTAGRAM_APP_SECRET'),      // webhook imza doğrulaması
        'verify_token' => env('INSTAGRAM_VERIFY_TOKEN'),    // webhook kurulum doğrulaması
        'api_version'  => env('INSTAGRAM_API_VERSION', 'v27.0'),
        'graph_url'    => env('INSTAGRAM_GRAPH_URL', 'https://graph.instagram.com'),
        'site_url'     => env('SITE_URL', 'https://ripehome.com.tr'), // ürün linkleri için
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
