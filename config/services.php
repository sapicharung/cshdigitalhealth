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

    'vnc' => [
        'password' => env('VNC_PASSWORD', '4Sh0sp@remote'),
    ],

    'moph_notify' => [
        'url' => env('MOPH_NOTIFY_URL') ?: env('MOPH_API_URL', 'https://morpromt2f.moph.go.th/api/notify/send'),
        'client_header' => env('MOPH_NOTIFY_CLIENT_HEADER', 'client-key'),
        'secret_header' => env('MOPH_NOTIFY_SECRET_HEADER', 'secret-key'),
        'verify_ssl' => env('MOPH_NOTIFY_VERIFY_SSL', false),
        'client_id' => env('MOPH_NOTIFY_CLIENT_ID') ?: env('MOPH_CLIENT_ID'),
        'secret' => env('MOPH_NOTIFY_SECRET') ?: env('MOPH_NOTIFY_CLIENT_SECRET') ?: env('MOPH_SECRET'),

        // กลุ่มแจ้งเตือนรายงาน Blood Alcohol (ทุกวันเวลา 07:30, 15:30, 23:30)
        'blood_alc' => [
            'url' => env('MOPH_NOTIFY_BLOOD_ALC_URL') ?: env('MOPH_NOTIFY_URL') ?: env('MOPH_API_URL', 'https://morpromt2f.moph.go.th/api/notify/send'),
            'client_id' => env('MOPH_NOTIFY_BLOOD_ALC_CLIENT_ID') ?: env('MOPH_NOTIFY_CLIENT_ID') ?: env('MOPH_CLIENT_ID'),
            'secret' => env('MOPH_NOTIFY_BLOOD_ALC_SECRET') ?: env('MOPH_NOTIFY_SECRET') ?: env('MOPH_NOTIFY_CLIENT_SECRET') ?: env('MOPH_SECRET'),
            'summary_start_date' => env('BLOOD_ALC_SUMMARY_START_DATE', '2026-12-29'),
            'summary_end_date' => env('BLOOD_ALC_SUMMARY_END_DATE', '2027-01-04'),
        ],
    ],

];
