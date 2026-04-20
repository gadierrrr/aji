<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

// Pretty POI URL rewrite: /poi/{slug}
if (preg_match('#^/poi/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/poi.php';
    exit;
}

switch ($path) {
    case '/':        require __DIR__ . '/home.php';    break;
    case '/map':       require __DIR__ . '/map.php';       break;
    case '/itinerary': require __DIR__ . '/itinerary.php'; break;
    case '/cruise':    require __DIR__ . '/cruise.php';    break;
    case '/account':   require __DIR__ . '/account.php';   break;
    case '/pricing':   require __DIR__ . '/pricing.php';   break;
    case '/checkout-success': require __DIR__ . '/checkout-success.php'; break;
    case '/logout':
        logoutUser();
        redirect('/');
    default:
        http_response_code(404);
        require __DIR__ . '/404.php';
}
