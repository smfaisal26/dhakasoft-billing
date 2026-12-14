<?php

return [
    // logicboxes (ResellerClub, ResellerCamp, ...), namesilo, sav (Sav.com) or none (admin registers domains by hand)
    'driver' => env('REGISTRAR_DRIVER', 'none'),
    'renew_days_before' => (int) env('DOMAIN_RENEW_DAYS_BEFORE', 30),
    'logicboxes' => [
        'test_mode' => env('LOGICBOXES_TEST_MODE', true),
        'reseller_id' => env('LOGICBOXES_RESELLER_ID'),
        'api_key' => env('LOGICBOXES_API_KEY'),
    ],
    'namesilo' => [
        'api_key' => env('NAMESILO_API_KEY'),
    ],
    'sav' => [
        'api_key' => env('SAV_API_KEY'),
    ],
];
