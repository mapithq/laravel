<?php

return [
    'stripe' => [
        'secret' => env('STRIPE_SECRET', 'sk_leak_me_not'),
    ],
    'twilio' => [
        'sid' => env('TWILIO_SID'),
    ],
    'crm' => [
        'url' => 'https://api.crm.example.com/v2',
        'token' => env('CRM_TOKEN', 'tok_leak_me_not'),
    ],
    'geo' => [
        'url' => env('GEO_URL', 'https://leak-me-not.example.com'),
    ],
    'unused' => [
        'key' => env('UNUSED_KEY'),
    ],
];
