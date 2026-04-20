<?php
// Built-in PHP server router.
// Usage: php -S 127.0.0.1:8082 -t public scripts/dev-router.php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

// Serve static files directly.
$file = __DIR__ . '/../public' . $uri;
if ($uri !== '/' && is_file($file)) return false;

// Pretty routes delegated to front controller.
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../public/index.php';
