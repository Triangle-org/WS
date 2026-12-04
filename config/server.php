<?php declare(strict_types=1);

return [
    'env_file' => '.env',
    'app_path' => base_path('app'),
    'public_path' => run_path('public'),
    'runtime_path' => run_path('runtime'),

    'error_reporting' => E_ALL,
    'default_timezone' => triangle_env('APP_TIMEZONE', 'Europe/Moscow'),

    // Keep one worker because connection groups are process-local.
    'name' => triangle_env('APP_NAME', 'Triangle App'),
    'count' => 1,
    'listen' => triangle_env('SERVER_LISTEN', 'websocket://0.0.0.0:8080'),
    'context' => [],
    'user' => triangle_env('SERVER_USER', ''),
    'group' => triangle_env('SERVER_GROUP', ''),
    'reloadable' => triangle_env('SERVER_RELOADABLE', true),
    'reusePort' => triangle_env('SERVER_REUSE_PORT', false),

    'handler' => Triangle\Ws\App::class,
    'constructor' => [
        'requestClass' => \Triangle\Request::class,
        'logger' => support\Log::channel(),
    ],

    // Master process files.
    'pid_file' => runtime_path(triangle_env('SERVER_FILE_PID', 'triangle.pid')),
    'status_file' => runtime_path(triangle_env('SERVER_FILE_STATUS', 'triangle.status')),
    'stdout_file' => runtime_path(triangle_env('SERVER_FILE_STDOUT', 'logs/stdout.log')),
    'log_file' => runtime_path(triangle_env('SERVER_FILE_LOG', 'logs/server.log')),
    'stop_timeout' => triangle_env('SERVER_STOP_TIMEOUT', 2),
    'max_package_size' => 10 * 1024 * 1024,
];
