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
        'client_id' => env('HMRC_CLIENT_ID'),
        'client_secret' => env('HMRC_CLIENT_SECRET'),
        'redirect_uri' => env('HMRC_REDIRECT_URI', env('APP_URL') . '/api/hmrc/callback'),
        'base_url' => env('HMRC_BASE_URL', 'https://secure.dev.gateway.gov.uk'),
        'submission_url' => env('HMRC_SUBMISSION_URL'),
        'poll_url' => env('HMRC_POLL_URL'),
        'sandbox_mode' => env('HMRC_SANDBOX_MODE', true),
        'gateway_test' => env('HMRC_GATEWAY_TEST', 1),
        'sender_id' => env('HMRC_SENDER_ID'),
        'sender_password' => env('HMRC_SENDER_PASSWORD'),
        'employer_reference' => env('HMRC_EMPLOYER_REFERENCE'),
        'accounts_office_reference' => env('HMRC_ACCOUNTS_OFFICE_REFERENCE'),
        'scopes' => [
            'read:payroll-employment-information',
            'write:payroll-employment-information'
        ],
        'vendor_id' => env('HMRC_VENDOR_ID', 'VENDOR123'),
        'product_name' => env('HMRC_PRODUCT_NAME', env('APP_NAME', 'TaxSubmit Studio')),
        'product_version' => env('HMRC_PRODUCT_VERSION', '1.0'),
    ],

];
