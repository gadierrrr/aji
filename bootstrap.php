<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('PUBLIC_ROOT', __DIR__ . '/public');

require_once APP_ROOT . '/inc/env.php';
loadEnv(APP_ROOT . '/.env');

require_once APP_ROOT . '/inc/error-handler.php';
require_once APP_ROOT . '/inc/session.php';
require_once APP_ROOT . '/inc/security_headers.php';
require_once APP_ROOT . '/inc/helpers.php';
require_once APP_ROOT . '/inc/csrf.php';
require_once APP_ROOT . '/inc/db.php';
require_once APP_ROOT . '/inc/validate.php';
require_once APP_ROOT . '/inc/auth.php';
require_once APP_ROOT . '/inc/rate_limiter.php';

startSession();
sendSecurityHeaders();

// Rate-limit /api/* requests. Webhooks exempt (signed, M2M).
$__path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (is_string($__path) && str_starts_with($__path, '/api/') && !str_starts_with($__path, '/api/webhooks/')) {
    rate_enforce_api(trim($__path, '/'));
}
unset($__path);
