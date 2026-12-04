<?php declare(strict_types=1);

return [
    // Empty means browser clients must use the same origin as the WS endpoint.
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string)triangle_env('WS_ALLOWED_ORIGINS', '')),
    ), static fn (string $origin): bool => $origin !== '')),
];
