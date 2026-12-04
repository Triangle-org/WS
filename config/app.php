<?php declare(strict_types=1);

return [
    'debug' => (bool)triangle_env('APP_DEBUG', false),
    'name' => triangle_env('APP_NAME', 'Triangle App'),
    'plugin_alias' => triangle_env('APP_PLUGIN_ALIAS', 'plugin'),
    'plugin_uri' => triangle_env('APP_PLUGIN_URI', 'app'),
    'controller_suffix' => triangle_env('CONTROLLER_SUFFIX', ''),
    'controller_reuse' => triangle_env('CONTROLLER_REUSE', true),
];
