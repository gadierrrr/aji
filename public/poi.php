<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/poi.php';

try {
    $slug = validate_slug($_GET['slug'] ?? '');
} catch (ValidationException) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$poi = poi_find_by_slug($slug);
if (!$poi) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$etag = '"' . substr(sha1($slug . ':' . (string)$poi['updated_at']), 0, 16) . '"';
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=300, stale-while-revalidate=86400');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

$photos = poi_photos((int)$poi['id']);

$title = $poi['name'] . ' — Aji';
$user = currentUser();
require APP_ROOT . '/components/header.php';
require APP_ROOT . '/components/poi/detail.php';
require APP_ROOT . '/components/footer.php';
