<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/poi.php';

try {
    $q = validate_str($_GET['q'] ?? '', 120, 0);
    $limit = validate_int($_GET['limit'] ?? 20, 1, 50);
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$results = poi_search($q, $limit);

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    $query = $q;
    require APP_ROOT . '/components/poi/search-results.php';
    exit;
}

jsonResponse(['query' => $q, 'results' => $results]);
