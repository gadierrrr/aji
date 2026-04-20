<?php
declare(strict_types=1);

function startSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    $secure = env('SESSION_SECURE', '0') === '1';
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure',   $secure ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '1800');
    ini_set('session.name', env('SESSION_NAME', 'AJI_SESSION'));
    session_start();
}
