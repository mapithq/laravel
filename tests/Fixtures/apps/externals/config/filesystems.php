<?php

return [
    'default' => env('FILESYSTEM_DISK', 's3'),
    'disks' => [
        'local' => ['driver' => 'local'],
        'media' => ['driver' => 's3', 'bucket' => env('AWS_BUCKET')],
    ],
];
