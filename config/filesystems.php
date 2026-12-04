<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            // serve: false, disk ini tak punya URL signed; bila aktif, route
            // /storage/{path}-nya men-*shadow* symlink publik (403 saat symlink hilang).
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('S3_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('S3_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('S3_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
            'bucket' => env('S3_BUCKET', env('AWS_BUCKET')),
            'url' => env('AWS_URL'),
            'endpoint' => env('S3_ENDPOINT', env('AWS_ENDPOINT')),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Archive box QR storage
    |--------------------------------------------------------------------------
    |
    | Local development defaults to the public disk. Production must select
    | persistent storage explicitly (for example BOX_QR_DISK=s3). The image
    | endpoint streams files through Laravel, so the selected disk can remain
    | private and does not need a public URL or storage symlink.
    |
    */
    'box_qr_disk' => env('BOX_QR_DISK', 'public'),
    'box_qr_backup_disk' => env('BOX_QR_BACKUP_DISK', 'local'),
    'box_qr_legacy_disks' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('BOX_QR_LEGACY_DISKS', 'public')),
    ))),

];
