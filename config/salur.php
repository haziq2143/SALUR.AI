<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout_seconds' => 4,
    ],

    'demo' => [
        'cookie_name' => 'salur_demo_session',
        'ttl_hours' => 24,
        'max_sessions_per_ip_per_hour' => 20,
        'default_critical_threshold' => 0.40,
        'default_surplus_threshold' => 1.20,
        'preset_locations' => [
            ['label' => 'Pusat Kota (Cendana)', 'latitude' => -6.2088, 'longitude' => 106.8456],
            ['label' => 'Kecamatan Sukamaju (Barat)', 'latitude' => -6.2250, 'longitude' => 106.8250],
            ['label' => 'Kecamatan Harapan (Timur)', 'latitude' => -6.1950, 'longitude' => 106.8700],
            ['label' => 'Desa Cibodas (Utara)', 'latitude' => -6.1750, 'longitude' => 106.8450],
            ['label' => 'Kampung Pesisir (Selatan)', 'latitude' => -6.2450, 'longitude' => 106.8500],
        ],
    ],

    'timezone_display' => 'Asia/Jakarta',
];
