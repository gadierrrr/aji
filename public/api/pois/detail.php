<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/poi.php';

try {
    $slug = validate_slug($_GET['slug'] ?? '');
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$poi = poi_find_by_slug($slug);
if (!$poi) {
    http_response_code(404);
    if (isHtmx()) { echo '<p class="p-4 text-sm text-slate-500">Not found.</p>'; exit; }
    jsonResponse(['error' => 'not found'], 404);
}

$etag = '"' . substr(sha1($slug . ':' . (string)$poi['updated_at']), 0, 16) . '"';
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=300, stale-while-revalidate=86400');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

$photos = poi_photos((int)$poi['id']);

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    require APP_ROOT . '/components/poi/detail.php';
    exit;
}

jsonResponse(['poi' => $poi, 'photos' => $photos]);
