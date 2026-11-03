<?php

return [

    /*
    | Konfigurasi monetization EventPass Phase 4.
    */

    // Event hanya boleh dibuat/dihapus admin (finalized permissions prompt.txt).
    'self_service_event_creation' => env('EVENTPASS_SELF_SERVICE_CREATION', false),

    // Checkout upgrade/extend oleh member; bila false, pengajuan transaksi butuh konfirmasi admin.
    'self_service_checkout' => env('EVENTPASS_SELF_SERVICE_CHECKOUT', false),

    'billing' => [
        'gateway' => env('EVENTPASS_BILLING_GATEWAY', 'simulated'),
        'currency' => env('EVENTPASS_BILLING_CURRENCY', 'IDR'),
    ],

    // Ambang warning pemakaian: info / warning / penuh (persen).
    'usage_warnings' => [70, 90, 100],

    // Sementara waktu: fitur RSVP selalu aktif untuk semua paket (tanpa perlu snapshot per paket).
    'rsvp_feature_always_on' => env('EVENTPASS_RSVP_ALWAYS_ON', true),

    'defaults' => [
        'post_event_access_days' => 7,
        'grace_hours' => 72,
    ],
];
