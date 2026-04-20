<?php
declare(strict_types=1);

function loadEnv(string $path): void {
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
        $k = trim($k); $v = trim($v);
        if ($k === '') continue;
        if ((str_starts_with($v, '"') && str_ends_with($v, '"'))
         || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
            $v = substr($v, 1, -1);
        }
        $_ENV[$k] = $v;
        putenv("$k=$v");
    }
}

function env(string $key, ?string $default = null): ?string {
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : (string)$v;
}

function envRequire(string $key): string {
    $v = env($key);
    if ($v === null) throw new RuntimeException("Missing required env: {$key}");
    return $v;
}

function isDev(): bool { return env('APP_ENV', 'dev') !== 'production'; }
