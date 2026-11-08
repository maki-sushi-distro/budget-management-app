<?php

return [
    'current_kek_version' => env('DATA_SECURITY_CURRENT_KEK_VERSION', 'v1'),

    'keks' => [
        'v1' => env('DATA_SECURITY_KEK_V1'),
    ],

    'identity_index_key' => env('DATA_SECURITY_IDENTITY_INDEX_KEY'),
];
