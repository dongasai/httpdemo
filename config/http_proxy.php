<?php

return [
    'default_timeout' => 30,
    'max_timeout' => 300,
    'connect_timeout' => 10,

    'max_file_size' => 104857600,
    'allowed_mime_types' => '*',
    'file_storage_disk' => 'local',
    'file_storage_path' => 'http_files',

    'max_response_size' => 10485760,
    'max_redirects' => 5,

    'verify_ssl' => env('HTTP_PROXY_VERIFY_SSL', true),

    'sensitive_headers' => [
        'authorization',
        'x-api-key',
        'cookie',
        'set-cookie',
    ],

    'log_requests' => true,
    'log_level' => env('HTTP_PROXY_LOG_LEVEL', 'info'),

    // Password required to view request logs web UI (/request_logs).
    // Leave empty to disable password protection.
    'log_view_password' => env('LOG_VIEW_PASSWORD', ''),
];
