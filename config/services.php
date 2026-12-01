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
        'couriers' => env('RAJAONGKIR_COURIERS', env('RAJAONGKIR_COURIER', 'jne')),
        // Berat cadangan (gram) per produk bila berat produk belum diisi admin.
        'default_weight' => (int) env('RAJAONGKIR_DEFAULT_WEIGHT', 300),
    ],

    // Komerce Delivery/Order API: membuat order kurir + minta jemput, hasilnya nomor resi (AWB) resmi.
    // Key BERBEDA dari RajaOngkir (ongkir): ambil di https://collaborator.komerce.id > API Key (Delivery).
    'komerce' => [
        'api_key' => env('KOMERCE_DELIVERY_API_KEY'),
        // Sandbox: https://api-sandbox.collaborator.komerce.id  (tidak membuat pengiriman sungguhan, hanya JNE & Ninja)
        'base_url' => env('KOMERCE_DELIVERY_BASE_URL', 'https://api.collaborator.komerce.id'),
        'pickup_vehicle' => env('KOMERCE_PICKUP_VEHICLE', 'Motor'), // Motor | Mobil | Truk
        // Cadangan bila Pengaturan Akun admin belum memuat telepon/email/alamat toko.
        'shipper_phone' => env('KOMERCE_SHIPPER_PHONE'),
        'shipper_email' => env('KOMERCE_SHIPPER_EMAIL'),
        'shipper_address' => env('KOMERCE_SHIPPER_ADDRESS', 'Jl. Kenongo No.19, Krajan, Pringu, Bululawang, Malang'),
        // Dimensi cadangan (cm) bila produk belum punya panjang/lebar/tinggi.
        'default_dimension' => ['length' => 25, 'width' => 20, 'height' => 5],
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];