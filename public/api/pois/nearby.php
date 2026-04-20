<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/poi.php';

try {
    [$lat, $lng] = validate_latlng($_GET['lat'] ?? null, $_GET['lng'] ?? null);
    $r = validate_int($_GET['r'] ?? 5000, 50, 100000);
    $limit = validate_int($_GET['limit'] ?? 20, 1, 50);
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$rows = poi_nearby($lat, $lng, $r, $limit);

header('Cache-Control: public, max-age=120');

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    $results = $rows;
    $query = '';
    require APP_ROOT . '/components/poi/search-results.php';
    exit;
}

jsonResponse(['results' => $rows]);
