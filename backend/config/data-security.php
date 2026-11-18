<?php

return [
    'current_kek_version' => env('DATA_SECURITY_CURRENT_KEK_VERSION', 'v1'),

    'keks' => [
        'v1' => env('DATA_SECURITY_KEK_V1'),
        'v2' => env('DATA_SECURITY_KEK_V2'),
        'v3' => env('DATA_SECURITY_KEK_V3'),
        'v4' => env('DATA_SECURITY_KEK_V4'),
        'v5' => env('DATA_SECURITY_KEK_V5'),
    ],

    'identity_index_key' => env('DATA_SECURITY_IDENTITY_INDEX_KEY'),
];
