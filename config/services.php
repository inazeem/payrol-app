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

    'hmrc' => [
        'client_id' => env('HMRC_CLIENT_ID', 'sandbox-client-id'),
        'client_secret' => env('HMRC_CLIENT_SECRET', 'sandbox-client-secret'),
        'redirect_uri' => env('HMRC_REDIRECT_URI', 'http://localhost:8000/api/hmrc/callback'),
        'sandbox_mode' => env('HMRC_SANDBOX_MODE', true),
        'base_url' => env('HMRC_BASE_URL', 'https://test-api.service.hmrc.gov.uk'),
        'employer_reference' => env('HMRC_EMPLOYER_REFERENCE', '123/AB12345'),
        'accounts_office_reference' => env('HMRC_ACCOUNTS_OFFICE_REFERENCE', '123PA00012345'),
    ],

];
