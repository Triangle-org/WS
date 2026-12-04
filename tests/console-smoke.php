<?php declare(strict_types=1);

$root = dirname(__DIR__);
$process = proc_open(
    [PHP_BINARY, $root . '/master', 'list', '--no-interaction'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $root,
);

if (!is_resource($process)) {
    throw new RuntimeException('Could not start the Triangle console smoke check');
}

fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);

if ($exitCode !== 0 || !str_contains($stdout, 'Triangle Console')) {
    throw new RuntimeException("Triangle console did not boot successfully.\n$stdout\n$stderr");
}

fwrite(STDOUT, "Triangle console startup check passed.\n");
