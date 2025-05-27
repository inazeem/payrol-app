<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HMRC API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for HMRC Real-Time Information (RTI) API integration
    |
    */

    'sandbox' => env('HMRC_SANDBOX', true),
    
    'client_id' => env('HMRC_CLIENT_ID'),
    
    'client_secret' => env('HMRC_CLIENT_SECRET'),
    
    'access_token' => env('HMRC_ACCESS_TOKEN'),
    
    'refresh_token' => env('HMRC_REFRESH_TOKEN'),
    
    'redirect_uri' => env('HMRC_REDIRECT_URI', env('APP_URL') . '/hmrc/callback'),
    
    'employer_reference' => env('HMRC_EMPLOYER_REFERENCE'),
    
    'accounts_office_reference' => env('HMRC_ACCOUNTS_OFFICE_REFERENCE'),
    
    /*
    |--------------------------------------------------------------------------
    | API Endpoints
    |--------------------------------------------------------------------------
    */
    
    'endpoints' => [
        'sandbox' => 'https://test-api.service.hmrc.gov.uk',
        'production' => 'https://api.service.hmrc.gov.uk',
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Submission Settings
    |--------------------------------------------------------------------------
    */
    
    'auto_submit' => env('HMRC_AUTO_SUBMIT', false),
    
    'max_retries' => env('HMRC_MAX_RETRIES', 3),
    
    'retry_delay' => env('HMRC_RETRY_DELAY', 300), // seconds
    
    /*
    |--------------------------------------------------------------------------
    | Tax Year Settings
    |--------------------------------------------------------------------------
    */
    
    'current_tax_year' => '2024-25',
    
    'tax_year_start_month' => 4, // April
    
    'tax_year_start_day' => 6,
]; 