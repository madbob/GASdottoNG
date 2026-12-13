<?php

return [
    'network' => env('GASDOTTO_NET'),

    'storage' => [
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
