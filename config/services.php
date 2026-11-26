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

'rajaongkir' => [
        // RajaOngkir kini dikelola Komerce (API lama api.rajaongkir.com sudah dimatikan).
        // Nama variabel lama (RAJAONGKIR_KEY, RAJAONGKIR_ORIGIN_ID, RAJAONGKIR_COURIER) tetap dibaca.
        'api_key' => env('RAJAONGKIR_API_KEY', env('RAJAONGKIR_KEY')),
        // Bila .env masih berisi alamat API lama, otomatis dialihkan ke alamat baru.
        'base_url' => str_contains((string) env('RAJAONGKIR_BASE_URL'), 'api.rajaongkir.com') || ! env('RAJAONGKIR_BASE_URL')
            ? 'https://rajaongkir.komerce.id/api/v1'
            : env('RAJAONGKIR_BASE_URL'),
        // ID tujuan (kecamatan/kelurahan) toko versi Komerce, cari: php artisan rajaongkir:cari "Bululawang"
        'origin' => env('RAJAONGKIR_ORIGIN', env('RAJAONGKIR_ORIGIN_ID')),
        // Kurir yang dibandingkan (kode dipisah titik dua). Yang termurah ditampilkan ke pembeli.
        'couriers' => env('RAJAONGKIR_COURIERS', env('RAJAONGKIR_COURIER', 'jne:sicepat:jnt')),
        // Berat cadangan (gram) per produk bila berat produk belum diisi admin.
        'default_weight' => (int) env('RAJAONGKIR_DEFAULT_WEIGHT', 300),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

];