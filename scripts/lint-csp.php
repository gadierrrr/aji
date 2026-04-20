<?php
declare(strict_types=1);

/**
 * Fails if any .php file under components/ or public/ has an inline
 * <script> tag without a nonce= attribute. External <script src="…"></script>
 * is fine without nonce (CSP matches host list), but inline code must be nonced.
 */

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$root = realpath(__DIR__ . '/..');
$dirs = [$root . '/components', $root . '/public'];
$bad = [];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($rii as $file) {
        if (!$file->isFile()) continue;
        $ext = $file->getExtension();
        if (!in_array($ext, ['php','html'], true)) continue;
        $path = $file->getPathname();
        $rel = substr($path, strlen($root) + 1);
        $src = (string)file_get_contents($path);
        // Match all <script ...> opening tags.
        if (preg_match_all('/<script\b([^>]*)>/i', $src, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as $match) {
                $attrs = $match[0];
                $offset = $match[1];
                $hasSrc   = preg_match('/\bsrc\s*=/i', $attrs);
                $hasNonce = preg_match('/\bnonce\s*=/i', $attrs);
                if (!$hasSrc && !$hasNonce) {
                    $line = substr_count($src, "\n", 0, $offset) + 1;
                    $bad[] = "$rel:$line: inline <script> without nonce";
                }
            }
        }
    }
}

if ($bad) {
    fwrite(STDERR, "lint-csp: FAIL\n");
    foreach ($bad as $b) fwrite(STDERR, "  $b\n");
    exit(1);
}
echo "lint-csp: ok\n";
