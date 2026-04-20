<?php
declare(strict_types=1);

/**
 * Routing service: drive times + TSP.
 *
 * Primary source: OSRM public API (router.project-osrm.org /table) with
 * 24-hour SQLite cache keyed on rounded coordinate pairs.
 *
 * Fallback: Haversine × 1.4 (detour factor) ÷ 35 mph.
 */

const ROUTING_CACHE_TTL = 86400;
const ROUTING_DETOUR_FACTOR = 1.4;
const ROUTING_AVG_MPH = 35.0;

/**
 * @param array<int,array{lat:float,lng:float}> $points
 * @return array<int,array<int,int>> duration_s matrix[i][j]
 */
function routing_drive_time_matrix(array $points): array {
    $n = count($points);
    $matrix = [];
    for ($i = 0; $i < $n; $i++) {
        $matrix[$i] = array_fill(0, $n, 0);
    }
    if ($n < 2) return $matrix;

    $pending = [];
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            if ($i === $j) continue;
            $key = routing__cache_key($points[$i], $points[$j]);
            $hit = queryOne(
                'SELECT duration_s FROM route_cache WHERE key = ? AND cached_at > ?',
                [$key, time() - ROUTING_CACHE_TTL]
            );
            if ($hit) {
                $matrix[$i][$j] = (int)$hit['duration_s'];
            } else {
                $pending[] = [$i, $j];
            }
        }
    }

    if (!$pending) return $matrix;

    $osrm = routing__osrm_table($points);
    foreach ($pending as [$i, $j]) {
        $dur = $osrm[$i][$j] ?? null;
        $dist = 0;
        $provider = 'haversine';
        if ($dur === null) {
            $dur = routing_haversine_seconds($points[$i], $points[$j]);
        } else {
            $provider = 'osrm';
        }
        $matrix[$i][$j] = (int)$dur;
        $key = routing__cache_key($points[$i], $points[$j]);
        execute(
            'INSERT OR REPLACE INTO route_cache (key, duration_s, distance_m, provider, cached_at) VALUES (?,?,?,?,?)',
            [$key, (int)$dur, $dist, $provider, time()]
        );
    }
    return $matrix;
}

/** @param array{lat:float,lng:float} $a @param array{lat:float,lng:float} $b */
function routing_haversine_seconds(array $a, array $b): int {
    $R = 6371000.0;
    $dLat = deg2rad($b['lat'] - $a['lat']);
    $dLng = deg2rad($b['lng'] - $a['lng']);
    $h = sin($dLat/2)**2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng/2)**2;
    $meters = 2 * $R * asin(min(1.0, sqrt($h)));
    $miles = $meters / 1609.344;
    $hours = $miles * ROUTING_DETOUR_FACTOR / ROUTING_AVG_MPH;
    return (int)round($hours * 3600);
}

/**
 * 2-opt TSP with a fixed starting index.
 * @param array<int,int> $indices order of points
 * @param array<int,array<int,int>> $matrix
 * @return array<int,int> improved order
 */
function routing_two_opt(array $indices, array $matrix): array {
    $n = count($indices);
    if ($n < 4) return $indices;
    $improved = true;
    $iter = 0;
    while ($improved && $iter < 100) {
        $improved = false; $iter++;
        for ($i = 1; $i < $n - 1; $i++) {
            for ($k = $i + 1; $k < $n; $k++) {
                $a = $indices[$i-1]; $b = $indices[$i];
                $c = $indices[$k]; $d = $indices[$k+1] ?? null;
                $before = $matrix[$a][$b] + ($d !== null ? $matrix[$c][$d] : 0);
                $after  = $matrix[$a][$c] + ($d !== null ? $matrix[$b][$d] : 0);
                if ($after + 1 < $before) {
                    $slice = array_reverse(array_slice($indices, $i, $k - $i + 1));
                    array_splice($indices, $i, $k - $i + 1, $slice);
                    $improved = true;
                }
            }
        }
    }
    return $indices;
}

/**
 * Nearest-neighbor ordering from a fixed start index.
 * @param array<int,array<int,int>> $matrix
 * @return array<int,int>
 */
function routing_nearest_neighbor(array $matrix, int $start): array {
    $n = count($matrix);
    $visited = [$start => true];
    $order = [$start];
    $cur = $start;
    while (count($order) < $n) {
        $best = -1; $bestD = PHP_INT_MAX;
        for ($j = 0; $j < $n; $j++) {
            if (isset($visited[$j])) continue;
            if ($matrix[$cur][$j] < $bestD) { $bestD = $matrix[$cur][$j]; $best = $j; }
        }
        if ($best < 0) break;
        $visited[$best] = true;
        $order[] = $best;
        $cur = $best;
    }
    return $order;
}

/** @param array<int,array{lat:float,lng:float}> $points */
function routing__cache_key(array $a, array $b): string {
    return sprintf('%.4f,%.4f->%.4f,%.4f', $a['lat'], $a['lng'], $b['lat'], $b['lng']);
}

/**
 * @param array<int,array{lat:float,lng:float}> $points
 * @return array<int,array<int,int|null>>|array{}
 */
function routing__osrm_table(array $points): array {
    if (!env('OSRM_ENABLED', '0')) return [];
    $coords = [];
    foreach ($points as $p) $coords[] = sprintf('%.6f,%.6f', $p['lng'], $p['lat']);
    $url = 'https://router.project-osrm.org/table/v1/driving/' . implode(';', $coords) . '?annotations=duration';

    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) return [];
    $data = json_decode($body, true);
    if (!is_array($data) || ($data['code'] ?? '') !== 'Ok') return [];
    $dur = $data['durations'] ?? null;
    if (!is_array($dur)) return [];
    $out = [];
    foreach ($dur as $i => $row) {
        if (!is_array($row)) continue;
        foreach ($row as $j => $v) {
            $out[$i][$j] = is_numeric($v) ? (int)$v : null;
        }
    }
    return $out;
}
