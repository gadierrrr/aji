<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/google-oauth.php';

$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;
redirect(googleAuthUrl($state));
