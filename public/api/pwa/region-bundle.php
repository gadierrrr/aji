<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';

try {
    $region = validate_enum($_GET['region'] ?? '', ['metro','east','west','south','central','islands']);
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

// List of published POIs in the region and their detail URLs + hero photos.
$pois = query("
    SELECT p.id, p.slug, p.name
    FROM pois p
    JOIN towns t ON t.id = p.town_id
    WHERE t.region = ? AND p.status = 'published'
    ORDER BY p.updated_at DESC
", [$region]);

$urls = [];
foreach ($pois as $p) {
    $urls[] = '/poi/' . (string)$p['slug'];
    $urls[] = '/api/pois/detail.php?slug=' . rawurlencode((string)$p['slug']);
}
$photos = query("
    SELECT ph.path FROM photos ph
    JOIN pois p ON p.id = ph.poi_id
    JOIN towns t ON t.id = p.town_id
    WHERE t.region = ? AND ph.is_hero = 1
", [$region]);
foreach ($photos as $ph) {
    $urls[] = (string)$ph['path'];
}

header('Cache-Control: public, max-age=60');
jsonResponse([
    'region' => $region,
    'poi_count' => count($pois),
    'urls' => $urls,
]);
