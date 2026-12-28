<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    |--------------------------------------------------------------------------
    | Fault Notification (KAN-48 / KF-10)
    |--------------------------------------------------------------------------
    |
    | Channel used to deliver fault alerts to the technician group. Supported:
    | "telegram", "whatsapp" (Fonnte-compatible gateway), "webhook", "log".
    |
    */

    'fault_notification' => [
        'channel' => env('FAULT_NOTIFICATION_CHANNEL', 'log'),
        'timezone' => env('FAULT_NOTIFICATION_TIMEZONE', 'Asia/Jakarta'),
        'connect_timeout' => (int) env('FAULT_NOTIFICATION_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('FAULT_NOTIFICATION_TIMEOUT', 5),

        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
            'chat_id' => env('TELEGRAM_TECHNICIAN_CHAT_ID'),
        ],

        'whatsapp' => [
            'api_url' => env('WHATSAPP_API_URL', 'https://api.fonnte.com/send'),
            'token' => env('WHATSAPP_API_TOKEN'),
            'target' => env('WHATSAPP_TECHNICIAN_GROUP_ID'),
        ],

        'webhook' => [
            'url' => env('FAULT_NOTIFICATION_WEBHOOK_URL'),
            'secret' => env('FAULT_NOTIFICATION_WEBHOOK_SECRET'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fault Detection (KAN-46 / KF-08)
    |--------------------------------------------------------------------------
    |
    | Minimum normal current threshold (in Amperes) when a lamp is commanded ON.
    | Readings below this threshold trigger an automatic FaultTicket.
    |
    */

    'fault_detection' => [
        'min_normal_current_ampere' => (float) env('FAULT_MIN_NORMAL_CURRENT_AMPERE', 0.05),
        'min_normal_lamp_lux' => (float) env('FAULT_MIN_NORMAL_LAMP_LUX', 5.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Device Connectivity Timeout (KAN-47 / KF-08)
    |--------------------------------------------------------------------------
    |
    | Duration (in minutes) without telemetry before an active lamp node is
    | automatically marked as OFFLINE.
    |
    */

    'device_connectivity' => [
        'offline_timeout_minutes' => (int) env('DEVICE_OFFLINE_TIMEOUT_MINUTES', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | WebSocket IoT Gateway (ESP32 Full-Duplex Bridge)
    |--------------------------------------------------------------------------
    */

    'ws_gateway' => [
        'enabled' => (bool) env('WS_GATEWAY_ENABLED', true),
        'push_url' => env('WS_GATEWAY_PUSH_URL', 'http://127.0.0.1:8081/push'),
        'secret' => env('WS_GATEWAY_SECRET', ''),
        'timeout' => (float) env('WS_GATEWAY_TIMEOUT', 1.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Energy Recapitulation (KAN-56 / KF-13)
    |--------------------------------------------------------------------------
    |
    | Default nominal wattage, electricity tariff (IDR/kWh), and tail interval
    | used when integrating periodic adaptive vs 100% baseline consumption.
    |
    */

    'energy_recap' => [
        'default_nominal_power_watt' => (float) env('ENERGY_DEFAULT_NOMINAL_POWER_WATT', 100.0),
        'tariff_per_kwh' => (float) env('ENERGY_TARIFF_PER_KWH', 1500.0),
        'default_reading_interval_minutes' => (int) env('ENERGY_DEFAULT_READING_INTERVAL_MINUTES', 60),
    ],

];
