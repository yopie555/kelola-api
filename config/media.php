<?php

use App\Models\Item;
use App\Models\User;

return [
    'disk' => env('MEDIA_DISK', 'public'),

    'max_size_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 10240),

    'allowed_mimes' => [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'csv',
        'txt',
    ],

    'mediable_map' => [
        'item' => Item::class,
        'user' => User::class,
    ],
];
