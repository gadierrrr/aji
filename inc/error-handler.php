<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', isDev() ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('[aji] uncaught: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    if (isDev()) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "500 Internal Server Error\n\n" . $e . "\n";
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<h1>Something went wrong.</h1>';
    }
    exit;
});
