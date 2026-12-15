<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Social Login - Google Only
    |--------------------------------------------------------------------------
    | Google login has been recreated cleanly.
    | Facebook login is disabled for now and will be rebuilt later.
    |--------------------------------------------------------------------------
    */

  'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'mobile_web_client_id' => env('GOOGLE_MOBILE_WEB_CLIENT_ID'),
        'median_client_id' => env('MEDIAN_GOOGLE_CLIENT_ID'),
        'median_login_enabled' => env('MEDIAN_GOOGLE_LOGIN_ENABLED', false),
        'median_android_client_id' => env('MEDIAN_GOOGLE_ANDROID_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback', // <-- Change this to a relative path
    ],

    /*
    |--------------------------------------------------------------------------
    | Mailchimp
    |--------------------------------------------------------------------------
    */

    'mailchimp' => [
        'form_action' => env('MAILCHIMP_FORM_ACTION'),
    ],

];