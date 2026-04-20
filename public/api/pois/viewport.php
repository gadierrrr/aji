<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/poi.php';

try {
    $bboxRaw = $_GET['bbox'] ?? '';
    if (!is_string($bboxRaw)) throw new ValidationException('bad bbox');
    $parts = explode(',', $bboxRaw);
    if (count($parts) !== 4) throw new ValidationException('bbox requires 4 values');
    [$minLat, $minLng] = validate_latlng($parts[1], $parts[0]);
    [$maxLat, $maxLng] = validate_latlng($parts[3], $parts[2]);
    if ($minLat > $maxLat || $minLng > $maxLng) throw new ValidationException('bbox inverted');
    $zoom = validate_int($_GET['zoom'] ?? 0, 0, 22);
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$rows = poi_by_bbox($minLng, $minLat, $maxLng, $maxLat, $zoom);

header('Cache-Control: public, max-age=300, stale-while-revalidate=3600');

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<ul class="divide-y divide-slate-200">';
    foreach ($rows as $r) {
        if (isset($r['slug'])) {
            echo '<li class="p-3"><a class="font-medium text-ocean-700 hover:underline" href="/poi/' . h((string)$r['slug']) . '">' . h((string)$r['name']) . '</a></li>';
        }
    }
    echo '</ul>';
    exit;
}

$pins = [];
foreach ($rows as $r) {
    if (isset($r['slug'])) {
        $pins[] = [
            'id'       => (int)$r['id'],
            'slug'     => (string)$r['slug'],
            'name'     => (string)$r['name'],
            'lat'      => (float)$r['lat'],
            'lng'      => (float)$r['lng'],
            'category' => (string)$r['category_slug'],
            'icon'     => (string)$r['category_icon'],
        ];
    } else {
        $pins[] = [
            'cluster' => true,
            'count'   => (int)$r['count'],
            'lat'     => (float)$r['lat'],
            'lng'     => (float)$r['lng'],
        ];
    }
}
jsonResponse(['pins' => $pins]);
