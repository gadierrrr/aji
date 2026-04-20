<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/google-oauth.php';

$state = $_GET['state'] ?? '';
$expected = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if (!is_string($state) || $expected === '' || !hash_equals($expected, $state)) {
    http_response_code(400);
    exit('OAuth state mismatch');
}
if (!empty($_GET['error'])) {
    http_response_code(400);
    exit('OAuth error: ' . h((string)$_GET['error']));
}
$code = $_GET['code'] ?? '';
if (!is_string($code) || $code === '') {
    http_response_code(400);
    exit('Missing code');
}

$tokens = googleExchangeCode($code);
$profile = googleFetchUser((string)$tokens['access_token']);
$user = findOrCreateGoogleUser($profile);
loginUser((int)$user['id']);

$redirect = $_SESSION['post_login_redirect'] ?? '/';
unset($_SESSION['post_login_redirect']);
redirect(is_string($redirect) ? $redirect : '/');
