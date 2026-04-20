<?php
declare(strict_types=1);

/**
 * Fails if any PHP file outside inc/db.php uses $db->exec() with a variable,
 * or uses sprintf/concat to build SQL that includes $_GET/$_POST/$_COOKIE/$_REQUEST.
 *
 * Not a full parser — a tripwire. Keeps us honest.
 */

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$root = realpath(__DIR__ . '/..');
$skip = ['/node_modules/', '/data/', '/vendor/', '/tests/'];
$bad = [];

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($rii as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    foreach ($skip as $s) if (str_contains($path, $s)) continue 2;
    // Allow inc/db.php, migrations/*, scripts/migrate.php, scripts/audit-sql.php itself.
    $rel = substr($path, strlen($root) + 1);
    if ($rel === 'inc/db.php') continue;
    if (str_starts_with($rel, 'migrations/')) continue;
    if ($rel === 'scripts/migrate.php') continue;
    if ($rel === 'scripts/audit-sql.php') continue;

    $src = (string)file_get_contents($path);
    $lines = explode("\n", $src);
    foreach ($lines as $i => $line) {
        // $db->exec with anything that looks like interpolation.
        if (preg_match('/->\s*exec\s*\(\s*["\'][^"\']*\$/', $line)) {
            $bad[] = "$rel:" . ($i+1) . ": \$db->exec with interpolation";
        }
        // SQL keywords with concatenated superglobals.
        if (preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b.*(\$_GET|\$_POST|\$_COOKIE|\$_REQUEST)/i', $line)) {
            $bad[] = "$rel:" . ($i+1) . ": SQL with superglobal";
        }
    }
}

if ($bad) {
    fwrite(STDERR, "audit-sql: FAIL\n");
    foreach ($bad as $b) fwrite(STDERR, "  $b\n");
    exit(1);
}
echo "audit-sql: ok\n";
