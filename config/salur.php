<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout_seconds' => 4,
        'ask_timeout_seconds' => (int) env('GEMINI_ASK_TIMEOUT_SECONDS', 20),
    ],

    'demo' => [
        'cookie_name' => 'salur_demo_session',
        'ttl_hours' => 24,
        'max_sessions_per_ip_per_hour' => 20,
        'default_critical_threshold' => 0.40,
        'default_surplus_threshold' => 1.20,
        'preset_locations' => [
            ['label' => 'Pusat Kota Cilegon (Purwakarta / Alun-Alun)', 'latitude' => -6.0101, 'longitude' => 106.0399],
            ['label' => 'Kecamatan Citangkil (Cilegon Barat)', 'latitude' => -6.0405, 'longitude' => 106.0150],
            ['label' => 'Kecamatan Cibeber (Cilegon Timur)', 'latitude' => -6.0371, 'longitude' => 106.0636],
            ['label' => 'Kecamatan Grogol (Cilegon Utara)', 'latitude' => -5.9700, 'longitude' => 106.0217],
            ['label' => 'Kecamatan Ciwandan (Pesisir Barat Daya)', 'latitude' => -6.0333, 'longitude' => 105.9833],
        ],
    ],

    'timezone_display' => 'Asia/Jakarta',
];
