<?php declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

if (!function_exists('triangle_env') || !function_exists('response')) {
    throw new RuntimeException('Engine runtime helpers were not loaded');
}

$composer = json_decode(file_get_contents(dirname(__DIR__) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$requirements = $composer['require'];
if (($requirements['php'] ?? null) !== '^8.4.1') {
    throw new RuntimeException('PHP runtime constraint must match Console 2 support');
}

foreach ([
    'triangle/engine' => '^9.0',
    'triangle/engine-ws' => '^2.0',
    'triangle/console' => '^2.0',
    'triangle/database' => '^2.1',
    'triangle/events' => '^2.0',
] as $package => $constraint) {
    if (($requirements[$package] ?? null) !== $constraint) {
        throw new RuntimeException("Unexpected {$package} constraint");
    }
}

if (extension_loaded('pdo_mysql')) {
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (($severity & E_DEPRECATED) !== 0) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }
        return false;
    });
    try {
        $database = require dirname(__DIR__) . '/config/database.php';
    } finally {
        restore_error_handler();
    }
    if (!isset($database['connections']['mysql']['options']) || !is_array($database['connections']['mysql']['options'])) {
        throw new RuntimeException('MySQL SSL options must remain available without PHP deprecations');
    }
}

$configFiles = glob(dirname(__DIR__) . '/config/*.php') ?: [];
foreach ($configFiles as $file) {
    $source = file_get_contents($file);
    if (preg_match('/(?<!triangle_)\\benv\\s*\\(/', $source)) {
        throw new RuntimeException('Legacy env() helper remains in ' . basename($file));
    }
}

$app = require dirname(__DIR__) . '/config/app.php';
if (!is_bool($app['debug']) || !isset($app['plugin_alias'], $app['plugin_uri'])) {
    throw new RuntimeException('Application defaults are incomplete');
}

$server = require dirname(__DIR__) . '/config/server.php';
if ($server['count'] !== 1) {
    throw new RuntimeException('The starter must keep one worker while connection state is process-local');
}
if ($server['constructor']['requestClass'] !== \Triangle\Request::class) {
    throw new RuntimeException('WebSocket Engine and Engine must use the same request class');
}

$ws = require dirname(__DIR__) . '/config/ws.php';
if (!isset($ws['allowed_origins']) || !is_array($ws['allowed_origins']) || $ws['allowed_origins'] !== []) {
    throw new RuntimeException('WebSocket origin allowlist defaults must be an empty array');
}

putenv('WS_ALLOWED_ORIGINS=https://app.example.com, https://admin.example.com');
$ws = require dirname(__DIR__) . '/config/ws.php';
putenv('WS_ALLOWED_ORIGINS');
if ($ws['allowed_origins'] !== ['https://app.example.com', 'https://admin.example.com']) {
    throw new RuntimeException('WebSocket origin allowlist must parse exact comma-separated origins');
}

fwrite(STDOUT, "Configuration compatibility checks passed.\n");
