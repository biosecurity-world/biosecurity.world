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

    'notion' => [
        'database' => env('NOTION_DATABASE'),
        'token' => env('NOTION_TOKEN'),
        // The database as published to the web, browsable without a Notion account:
        // public_site hosts every published page, public_url opens the shared "Table" view.
        'public_site' => 'https://biosecurityworld.notion.site',
        'public_url' => 'https://biosecurityworld.notion.site/24326cc06be04b34a48076a260482c7b?v=1335ef216bed477f930de7c35d5a36e9',
    ],

    'logo_dev' => [
        'token' => env('LOGO_DEV_TOKEN'),
    ],

    'differ' => [
        'node_binary' => env('NODE_BINARY', 'node'),
        'chrome_binary' => env('CHROMIUM_BINARY', 'chromium'),
    ],
];
