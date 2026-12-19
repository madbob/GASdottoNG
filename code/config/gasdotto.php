<?php

return [
    'network' => env('GASDOTTO_NET'),

    'storage' => [
        'disk' => env('FILESYSTEM_FILES', 'local'),
        'folder' => env('STORAGE_FOLDER')
    ],

    'remote_index' => [
        'hub' => [
            'url' => env('HUB_URL')
        ],
        'nodes' => [
            'url' => env('NODES_URL')
        ],
    ],
];
