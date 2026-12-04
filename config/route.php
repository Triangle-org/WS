<?php declare(strict_types=1);

use Triangle\Response;
use Triangle\Router;

Router::any('/echo', static function (?string $message): Response {
    return new Response(200, [], $message ?? '');
});
