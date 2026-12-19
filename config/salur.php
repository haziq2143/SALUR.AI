<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout_seconds' => 4,
    ],

    'demo' => [
        'cookie_name' => 'salur_demo_session',
        'ttl_hours' => 24,
        'max_sessions_per_ip_per_hour' => 20,
        'default_critical_threshold' => 0.40,
        'default_surplus_threshold' => 1.20,
        'preset_locations' => [
            ['label' => 'Pusat Kota (Cendana)', 'latitude' => -6.9932, 'longitude' => 106.0385],
            ['label' => 'Kecamatan Sukamaju (Barat)', 'latitude' => -7.0085, 'longitude' => 106.0110],
            ['label' => 'Kecamatan Harapan (Timur)', 'latitude' => -6.9795, 'longitude' => 106.0620],
            ['label' => 'Desa Cibodas (Utara)', 'latitude' => -6.9610, 'longitude' => 106.0320],
            ['label' => 'Kampung Pesisir (Selatan)', 'latitude' => -7.0260, 'longitude' => 106.0460],
        ],
    ],

    'timezone_display' => 'Asia/Jakarta',
];
