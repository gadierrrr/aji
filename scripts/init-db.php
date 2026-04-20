<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$path = env('DB_PATH', './data/aji.db');
if ($path[0] !== '/') $path = APP_ROOT . '/' . ltrim($path, './');

foreach ([$path, $path . '-wal', $path . '-shm'] as $f) {
    if (is_file($f)) { unlink($f); echo "removed {$f}\n"; }
}

passthru(PHP_BINARY . ' ' . escapeshellarg(APP_ROOT . '/scripts/migrate.php'), $rc);
exit($rc);
