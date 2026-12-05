<?php declare(strict_types=1);

if (PHP_OS_FAMILY === 'Windows' || !function_exists('pcntl_fork') || !function_exists('posix_kill')) {
    fwrite(STDOUT, "WebSocket runtime smoke check skipped: Unix process support is required.\n");
    exit(0);
}

$root = dirname(__DIR__);
$portSocket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
if (!is_resource($portSocket)) {
    throw new RuntimeException("Could not reserve a port: $errorMessage ($errorCode)");
}
$address = stream_socket_get_name($portSocket, false);
fclose($portSocket);
$port = (int)substr(strrchr((string)$address, ':'), 1);
$runtimeName = 'ws-smoke-' . bin2hex(random_bytes(6));
$runtimeDir = $root . '/runtime/' . $runtimeName;
if (!mkdir($runtimeDir, 0700, true)) {
    throw new RuntimeException('Could not create an isolated runtime directory');
}

$environment = array_merge($_ENV, [
    'APP_DEBUG' => 'true',
    'SERVER_LISTEN' => "websocket://127.0.0.1:$port",
    'SERVER_COUNT' => '1',
    'SERVER_FILE_PID' => "$runtimeName/server.pid",
    'SERVER_FILE_STATUS' => "$runtimeName/server.status",
    'SERVER_FILE_STDOUT' => "$runtimeName/stdout.log",
    'SERVER_FILE_LOG' => "$runtimeName/server.log",
]);
$process = null;
$socket = null;
$processGroup = 0;

try {
    $process = proc_open(
        ['setsid', PHP_BINARY, $root . '/master', 'start'],
        [0 => ['pipe', 'r'], 1 => ['file', "$runtimeDir/process.log", 'a'], 2 => ['file', "$runtimeDir/process.log", 'a']],
        $pipes,
        $root,
        $environment,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start the WebSocket server');
    }
    fclose($pipes[0]);
    $processId = (int)proc_get_status($process)['pid'];
    $deadline = microtime(true) + 8;
    do {
        $socket = @stream_socket_client("tcp://127.0.0.1:$port", $errorCode, $errorMessage, 0.1);
        if (is_resource($socket)) {
            fclose($socket);
            $socket = null;
            break;
        }
        if (!proc_get_status($process)['running']) {
            throw new RuntimeException('WebSocket server exited during startup: ' . file_get_contents("$runtimeDir/process.log"));
        }
        usleep(50_000);
    } while (microtime(true) < $deadline);
    if (microtime(true) >= $deadline) {
        throw new RuntimeException('WebSocket server did not start listening');
    }

    $socket = stream_socket_client("tcp://127.0.0.1:$port", $errorCode, $errorMessage, 2);
    if (!is_resource($socket)) {
        throw new RuntimeException("Could not connect to WebSocket server: $errorMessage ($errorCode)");
    }
    stream_set_timeout($socket, 3);
    $key = base64_encode(random_bytes(16));
    fwrite($socket, "GET /echo HTTP/1.1\r\nHost: localhost:$port\r\nOrigin: https://untrusted.example\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $key\r\nSec-WebSocket-Version: 13\r\n\r\n");
    $rejectedHandshake = readHeaders($socket);
    if (!str_starts_with($rejectedHandshake, 'HTTP/1.1 403')) {
        throw new RuntimeException('Cross-origin WebSocket handshake did not return HTTP 403');
    }
    fclose($socket);
    $socket = null;

    $socket = stream_socket_client("tcp://127.0.0.1:$port", $errorCode, $errorMessage, 2);
    if (!is_resource($socket)) {
        throw new RuntimeException("Could not reconnect to WebSocket server: $errorMessage ($errorCode)");
    }
    stream_set_timeout($socket, 3);
    $key = base64_encode(random_bytes(16));
    fwrite($socket, "GET /echo HTTP/1.1\r\nHost: localhost:$port\r\nOrigin: http://localhost:$port\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $key\r\nSec-WebSocket-Version: 13\r\n\r\n");
    $handshake = readHeaders($socket);
    if (!str_starts_with($handshake, 'HTTP/1.1 101')
        || !str_contains($handshake, 'Sec-WebSocket-Accept: ' . base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true)))) {
        throw new RuntimeException('Same-origin WebSocket handshake failed: ' . $handshake);
    }

    writeMaskedTextFrame($socket, 'ping');
    $header = readExact($socket, 2);
    $length = ord($header[1]) & 0x7f;
    if ($length === 126) {
        $length = unpack('n', readExact($socket, 2))[1];
    } elseif ($length === 127) {
        throw new RuntimeException('Unexpected oversized response frame');
    }
    $message = readExact($socket, $length);
    if ($message !== 'ping') {
        throw new RuntimeException("Unexpected route response: $message");
    }

    fwrite(STDOUT, "WebSocket handshake, origin policy and route frame checks passed.\n");
} finally {
    if (is_resource($socket)) {
        fclose($socket);
    }
    if (is_resource($process)) {
        $status = proc_get_status($process);
        $processGroup = (int)@posix_getpgid((int)$status['pid']);
        if ($processGroup > 1) {
            @posix_kill(-$processGroup, SIGTERM);
            $deadline = microtime(true) + 2.0;
            while (@posix_kill(-$processGroup, 0) && microtime(true) < $deadline) {
                usleep(50_000);
            }
            if (@posix_kill(-$processGroup, 0)) {
                @posix_kill(-$processGroup, SIGKILL);
                usleep(100_000);
            }
        } elseif ($status['running']) {
            proc_terminate($process, SIGTERM);
        }
        proc_close($process);
    }
    removeTree($runtimeDir);
}

function readHeaders($socket): string
{
    $buffer = '';
    while (!str_contains($buffer, "\r\n\r\n")) {
        $chunk = fread($socket, 1024);
        if ($chunk === false || $chunk === '') {
            throw new RuntimeException('WebSocket handshake ended before headers were complete');
        }
        $buffer .= $chunk;
    }
    return $buffer;
}

function readExact($socket, int $length): string
{
    $buffer = '';
    while (strlen($buffer) < $length) {
        $chunk = fread($socket, $length - strlen($buffer));
        if ($chunk === false || $chunk === '') {
            throw new RuntimeException('WebSocket frame ended before the payload was complete');
        }
        $buffer .= $chunk;
    }
    return $buffer;
}

function writeMaskedTextFrame($socket, string $payload): void
{
    $mask = random_bytes(4);
    $masked = '';
    for ($index = 0; $index < strlen($payload); $index++) {
        $masked .= $payload[$index] ^ $mask[$index % 4];
    }
    fwrite($socket, chr(0x81) . chr(0x80 | strlen($payload)) . $mask . $masked);
}

function removeTree(string $directory): void
{
    if (is_link($directory) || !is_dir($directory)) {
        return;
    }

    for ($attempt = 0; $attempt < 5; $attempt++) {
        foreach (new FilesystemIterator($directory) as $entry) {
            $path = $entry->getPathname();
            if ($entry->isLink() || !$entry->isDir()) {
                @unlink($path);
            } else {
                removeTree($path);
            }
        }

        if (@rmdir($directory)) {
            return;
        }

        usleep(50_000);
    }

    throw new RuntimeException("Could not remove smoke-test runtime directory: $directory");
}
