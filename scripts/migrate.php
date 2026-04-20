<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$opts = getopt('', ['rollback::', 'check', 'dry-run', 'status']);
$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        version    TEXT PRIMARY KEY,
        applied_at INTEGER NOT NULL
    );
");

$files = glob(APP_ROOT . '/migrations/*.php') ?: [];
sort($files, SORT_STRING);

$applied = [];
$r = $db->query('SELECT version FROM schema_migrations ORDER BY version');
while ($row = $r->fetchArray(SQLITE3_ASSOC)) $applied[$row['version']] = true;

$versionFromPath = fn(string $p): string => basename($p, '.php');

if (isset($opts['status'])) {
    foreach ($files as $f) {
        $v = $versionFromPath($f);
        echo (isset($applied[$v]) ? '[x] ' : '[ ] ') . $v . "\n";
    }
    exit(0);
}

if (isset($opts['check'])) {
    foreach ($files as $f) {
        if (!isset($applied[$versionFromPath($f)])) {
            echo "pending: " . $versionFromPath($f) . "\n";
            exit(1);
        }
    }
    echo "up to date\n"; exit(0);
}

if (array_key_exists('rollback', $opts)) {
    $n = (int)($opts['rollback'] ?: 1);
    $versions = array_keys($applied);
    sort($versions);
    $toRollback = array_slice($versions, -$n);
    foreach (array_reverse($toRollback) as $v) {
        $path = APP_ROOT . "/migrations/{$v}.php";
        if (!is_file($path)) { fwrite(STDERR, "missing: {$path}\n"); exit(1); }
        $m = require $path;
        echo "rollback {$v}... ";
        if (isset($opts['dry-run'])) { echo "(dry-run)\n"; continue; }
        $db->exec('BEGIN');
        try {
            $m['down']($db);
            $st = $db->prepare('DELETE FROM schema_migrations WHERE version = ?');
            $st->bindValue(1, $v); $st->execute(); $st->close();
            $db->exec('COMMIT');
            echo "ok\n";
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
            exit(1);
        }
    }
    exit(0);
}

// up
$ran = 0;
foreach ($files as $f) {
    $v = $versionFromPath($f);
    if (isset($applied[$v])) continue;
    $m = require $f;
    echo "apply {$v}... ";
    if (isset($opts['dry-run'])) { echo "(dry-run)\n"; continue; }
    $db->exec('BEGIN');
    try {
        $m['up']($db);
        $st = $db->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)');
        $st->bindValue(1, $v); $st->bindValue(2, time(), SQLITE3_INTEGER);
        $st->execute(); $st->close();
        $db->exec('COMMIT');
        echo "ok\n";
        $ran++;
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
        exit(1);
    }
}
echo $ran ? "applied {$ran} migration(s)\n" : "nothing to apply\n";
