<?php
declare(strict_types=1);

/**
 * POI service layer. Procedural, prefix poi_*.
 * All functions return arrays with town + category joined where applicable.
 */

/** @return array<string,mixed>|null */
function poi_find_by_slug(string $slug): ?array {
    return queryOne("
        SELECT p.*,
               t.slug AS town_slug, t.name AS town_name, t.region AS town_region,
               c.slug AS category_slug, c.name AS category_name, c.icon AS category_icon
        FROM pois p
        JOIN towns t      ON t.id = p.town_id
        JOIN categories c ON c.id = p.category_id
        WHERE p.slug = ? AND p.status = 'published'
        LIMIT 1
    ", [$slug]);
}

/** @return array<int,array<string,mixed>> */
function poi_search(string $query, int $limit = 20): array {
    $q = trim($query);
    if ($q === '') return [];
    // FTS5 needs an MATCH expression; quote to make it safe as a phrase prefix search.
    $tokens = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $safe = [];
    foreach ($tokens as $tok) {
        $t = preg_replace('/[^\p{L}\p{N}]+/u', '', $tok);
        if ($t !== '' && $t !== null) $safe[] = '"' . $t . '"' . '*';
    }
    if (!$safe) return [];
    $match = implode(' ', $safe);

    return query("
        SELECT p.id, p.slug, p.name, p.summary, p.lat, p.lng,
               t.slug AS town_slug, t.name AS town_name,
               c.slug AS category_slug, c.name AS category_name, c.icon AS category_icon,
               bm25(pois_fts) AS rank
        FROM pois_fts
        JOIN pois p       ON p.id = pois_fts.rowid
        JOIN towns t      ON t.id = p.town_id
        JOIN categories c ON c.id = p.category_id
        WHERE pois_fts MATCH ? AND p.status = 'published'
        ORDER BY rank
        LIMIT ?
    ", [$match, $limit]);
}

/** @return array<int,array<string,mixed>> */
function poi_by_bbox(float $minLng, float $minLat, float $maxLng, float $maxLat, int $zoom): array {
    if ($zoom < 10) {
        // Server-side cluster via lat/lng quantize.
        $step = $zoom < 7 ? 0.5 : ($zoom < 9 ? 0.2 : 0.1);
        return query("
            SELECT
                COUNT(*)               AS count,
                AVG(lat)               AS lat,
                AVG(lng)               AS lng,
                CAST(lat/? AS INTEGER) AS gy,
                CAST(lng/? AS INTEGER) AS gx
            FROM pois
            WHERE status = 'published'
              AND lat BETWEEN ? AND ?
              AND lng BETWEEN ? AND ?
            GROUP BY gy, gx
            LIMIT 500
        ", [$step, $step, $minLat, $maxLat, $minLng, $maxLng]);
    }

    return query("
        SELECT p.id, p.slug, p.name, p.lat, p.lng,
               c.slug AS category_slug, c.icon AS category_icon
        FROM pois p
        JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published'
          AND p.lat BETWEEN ? AND ?
          AND p.lng BETWEEN ? AND ?
        LIMIT 500
    ", [$minLat, $maxLat, $minLng, $maxLng]);
}

/** @return array<int,array<string,mixed>> */
function poi_nearby(float $lat, float $lng, int $radiusMeters, int $limit = 20): array {
    // Approximate bbox prefilter, then exact Haversine sort.
    $degLat = $radiusMeters / 111000.0;
    $degLng = $radiusMeters / (111000.0 * max(cos(deg2rad($lat)), 0.01));
    $rows = query("
        SELECT p.id, p.slug, p.name, p.summary, p.lat, p.lng,
               t.slug AS town_slug, t.name AS town_name,
               c.slug AS category_slug, c.icon AS category_icon
        FROM pois p
        JOIN towns t      ON t.id = p.town_id
        JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published'
          AND p.lat BETWEEN ? AND ?
          AND p.lng BETWEEN ? AND ?
    ", [$lat - $degLat, $lat + $degLat, $lng - $degLng, $lng + $degLng]);

    $R = 6371000.0;
    foreach ($rows as &$r) {
        $dLat = deg2rad((float)$r['lat'] - $lat);
        $dLng = deg2rad((float)$r['lng'] - $lng);
        $a = sin($dLat/2)**2 + cos(deg2rad($lat)) * cos(deg2rad((float)$r['lat'])) * sin($dLng/2)**2;
        $r['distance_m'] = (int)round(2 * $R * asin(min(1.0, sqrt($a))));
    }
    unset($r);

    $rows = array_values(array_filter($rows, fn($r) => $r['distance_m'] <= $radiusMeters));
    usort($rows, fn($a, $b) => $a['distance_m'] <=> $b['distance_m']);
    return array_slice($rows, 0, $limit);
}

/** @return array<int,array<string,mixed>> */
function poi_photos(int $poiId): array {
    return query("
        SELECT id, path, width, height, alt, credit, is_hero, sort
        FROM photos WHERE poi_id = ? ORDER BY is_hero DESC, sort ASC, id ASC
    ", [$poiId]);
}
