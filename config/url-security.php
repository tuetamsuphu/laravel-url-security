<?php

return [
    'enabled' => env('URL_SECURITY_ENABLED', true),

    'separator' => '~',

    'key' => env('URL_SECURITY_KEY', env('APP_KEY')),

    'signature_length' => env('URL_SECURITY_SIGNATURE_LENGTH', 10),

    'sqids' => [
        'alphabet'   => env('URL_SECURITY_ALPHABET'),
        'min_length' => env('URL_SECURITY_MIN_LENGTH', 8),
    ],

    /*'encrypt' => [
        'id',
        'user',
        'product',
        'order',
        'teacher',
        'student',
        'p4_terms',
    ],*/

    'ignore' => [
        'page',
        'sort',
        'search',
        'q',
        'slug',
        'locale',
        'token',
    ],
    'middleware_groups' => ['web', 'api'],

    // Route KHÔNG bao giờ bị xử lý (encode lẫn decode), dù tham số trùng tên nhạy cảm.
    // Hỗ trợ wildcard: 'p4.*' khớp mọi route bắt đầu bằng p4.
    'except_routes' => [
        '*.index',
        '*.create',
        //'*.show',
    ],

    // Tham số mang giá trị URL/chuỗi tự do — KHÔNG BAO GIỜ đưa vào bước giải mã,
    // dù nó tình cờ chứa dấu separator.
    'skip_query_keys' => [
        'return_url',
        'redirect_to',
        'callback_url',
        'next',
    ],

];