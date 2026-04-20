<?php
declare(strict_types=1);

require_once APP_ROOT . '/inc/services/poi.php';
require_once APP_ROOT . '/inc/services/routing.php';
require_once APP_ROOT . '/inc/services/hours.php';

const ITIN_PACE_MIN = ['relaxed' => 360, 'balanced' => 480, 'packed' => 600];
const ITIN_LUNCH_MIN = 75;
const ITIN_DAY_START_HOUR = 9;

const CRUISE_PIERS = [
    'pan_american' => ['lat' => 18.4323, 'lng' => -66.1030, 'drive_radius_s' => 1800],
    'old_san_juan' => ['lat' => 18.4586, 'lng' => -66.1158, 'drive_radius_s' => 1200],
];
const CRUISE_PIER_BUFFER_S = 2700; // 45 minutes

/**
 * @param array{kind?:string,days?:int,region?:string,interests?:array<int,string>,pace?:string,
 *              start_lodging?:array{lat:float,lng:float}|null} $prefs
 * @return array<string,mixed>
 */
function itinerary_generate(array $prefs): array {
    $days = max(1, min(7, (int)($prefs['days'] ?? 3)));
    $region = isset($prefs['region']) && is_string($prefs['region']) ? $prefs['region'] : null;
    $interests = $prefs['interests'] ?? [];
    if (!is_array($interests)) $interests = [];
    $pace = is_string($prefs['pace'] ?? null) ? $prefs['pace'] : 'balanced';
    $dayBudget = ITIN_PACE_MIN[$pace] ?? ITIN_PACE_MIN['balanced'];
    $start = $prefs['start_lodging'] ?? null;

    $pool = itinerary__candidate_pool($region, $interests);
    if (!$pool) {
        return ['kind' => 'multi_day', 'days' => [], 'warning' => 'no POIs match filters'];
    }

    $used = [];
    $dayPlans = [];
    $now = time();
    $baseDate = strtotime('tomorrow 00:00', $now);

    for ($d = 0; $d < $days; $d++) {
        $dayStart = $baseDate + $d * 86400 + ITIN_DAY_START_HOUR * 3600;
        $available = array_values(array_filter($pool, fn($p) => !isset($used[(int)$p['id']])));
        if (!$available) break;

        $anchor = $available[0]; // highest-scoring unused
        $used[(int)$anchor['id']] = true;

        $remaining = array_values(array_filter($available, fn($p) => (int)$p['id'] !== (int)$anchor['id']));
        usort($remaining, function ($a, $b) use ($anchor) {
            $da = itinerary__hav($anchor, $a);
            $db = itinerary__hav($anchor, $b);
            return $da <=> $db;
        });

        $stops = [$anchor];
        $budget = $dayBudget - ITIN_LUNCH_MIN;
        $catCount = [(string)$anchor['category_slug'] => 1];
        $spent = (int)($anchor['typical_minutes'] ?? 60);

        foreach ($remaining as $cand) {
            if ($spent >= $budget) break;
            $cat = (string)$cand['category_slug'];
            if (($catCount[$cat] ?? 0) >= 2) continue; // diversity
            $dwell = (int)($cand['typical_minutes'] ?? 60);
            // Rough drive estimate from nearest existing stop.
            $minDrive = PHP_INT_MAX;
            foreach ($stops as $s) {
                $dt = routing_haversine_seconds(
                    ['lat' => (float)$s['lat'], 'lng' => (float)$s['lng']],
                    ['lat' => (float)$cand['lat'], 'lng' => (float)$cand['lng']]
                );
                if ($dt < $minDrive) $minDrive = $dt;
            }
            $driveMin = (int)ceil($minDrive / 60);
            if ($driveMin > 45) continue; // no long detours within a day
            if ($spent + $dwell + $driveMin > $budget) continue;
            $stops[] = $cand;
            $used[(int)$cand['id']] = true;
            $catCount[$cat] = ($catCount[$cat] ?? 0) + 1;
            $spent += $dwell + $driveMin;
        }

        $dayPlans[] = itinerary__schedule_day($stops, $dayStart, $start && $d === 0 ? $start : null);
    }

    return [
        'kind' => 'multi_day',
        'prefs' => $prefs,
        'days' => $dayPlans,
    ];
}

/**
 * @param array{pier?:string,arrival?:string,all_aboard?:string,interests?:array<int,string>} $prefs
 * @return array<string,mixed>
 */
function itinerary_generate_cruise(array $prefs): array {
    $pier = $prefs['pier'] ?? 'pan_american';
    if (!isset(CRUISE_PIERS[$pier])) $pier = 'pan_american';
    $pierInfo = CRUISE_PIERS[$pier];
    $interests = is_array($prefs['interests'] ?? null) ? $prefs['interests'] : [];

    $today = strtotime('today 00:00');
    $arrivalTs  = itinerary__parse_hm((string)($prefs['arrival']  ?? '09:00'), $today);
    $allAboardTs = itinerary__parse_hm((string)($prefs['all_aboard'] ?? '17:00'), $today);
    if ($allAboardTs <= $arrivalTs) $allAboardTs = $arrivalTs + 8 * 3600;

    $hardEndTs = $allAboardTs - CRUISE_PIER_BUFFER_S;
    $budget = $hardEndTs - $arrivalTs;
    if ($budget < 3600) {
        return ['kind' => 'cruise_day', 'days' => [], 'warning' => 'window too tight after pier buffer'];
    }

    $pool = itinerary__candidate_pool(null, $interests, cruiseOnly: true);
    // Filter to within pier drive radius.
    $pool = array_values(array_filter($pool, function ($p) use ($pierInfo) {
        $s = routing_haversine_seconds(
            ['lat' => $pierInfo['lat'], 'lng' => $pierInfo['lng']],
            ['lat' => (float)$p['lat'], 'lng' => (float)$p['lng']]
        );
        return $s <= $pierInfo['drive_radius_s'];
    }));

    // Sort by score (already scored) then pick by nearest-neighbor from pier.
    $used = [];
    $stops = [];
    $cur = ['lat' => $pierInfo['lat'], 'lng' => $pierInfo['lng']];
    $spent = 0;

    foreach ($pool as $cand) {
        if (isset($used[(int)$cand['id']])) continue;
        $drive = routing_haversine_seconds($cur, ['lat' => (float)$cand['lat'], 'lng' => (float)$cand['lng']]);
        $dwell = max(30, (int)($cand['typical_minutes'] ?? 60)) * 60;
        $returnDrive = routing_haversine_seconds(
            ['lat' => (float)$cand['lat'], 'lng' => (float)$cand['lng']],
            ['lat' => $pierInfo['lat'], 'lng' => $pierInfo['lng']]
        );
        if ($spent + $drive + $dwell + $returnDrive > $budget) continue;
        $stops[] = $cand;
        $used[(int)$cand['id']] = true;
        $spent += $drive + $dwell;
        $cur = ['lat' => (float)$cand['lat'], 'lng' => (float)$cand['lng']];
        if (count($stops) >= 4) break;
    }

    // Optional lunch insertion if plan ≥ 4 hours.
    $planScheduled = itinerary__schedule_day($stops, $arrivalTs, null, pierAnchor: $pierInfo);
    $planScheduled['pier'] = $pier;
    $planScheduled['all_aboard_ts'] = $allAboardTs;
    $planScheduled['hard_end_ts'] = $hardEndTs;

    return [
        'kind' => 'cruise_day',
        'prefs' => $prefs,
        'days' => [$planScheduled],
    ];
}

/**
 * @param array<int,string> $interests
 * @return array<int,array<string,mixed>>
 */
function itinerary__candidate_pool(?string $region, array $interests, bool $cruiseOnly = false): array {
    $sql = "
        SELECT p.id, p.slug, p.name, p.lat, p.lng, p.summary, p.typical_minutes,
               p.cruise_friendly, p.kid_friendly, p.indoor_ok,
               t.slug AS town_slug, t.name AS town_name, t.region AS town_region,
               c.slug AS category_slug, c.name AS category_name, c.icon AS category_icon,
               (SELECT COUNT(*) FROM photos ph WHERE ph.poi_id = p.id) AS photo_count
        FROM pois p
        JOIN towns t      ON t.id = p.town_id
        JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published'
    ";
    $params = [];
    if ($region !== null && $region !== '') {
        $sql .= " AND t.region = ?";
        $params[] = $region;
    }
    if ($cruiseOnly) {
        $sql .= " AND p.cruise_friendly = 1";
    }
    if ($interests) {
        $place = implode(',', array_fill(0, count($interests), '?'));
        $sql .= " AND c.slug IN ({$place})";
        foreach ($interests as $i) $params[] = $i;
    }
    $rows = query($sql, $params);

    $interestSet = array_fill_keys($interests, true);
    foreach ($rows as &$r) {
        $popularity = log(((int)$r['photo_count']) + 1) + 1.0;
        $match = isset($interestSet[(string)$r['category_slug']]) ? 1.0 : 0.3;
        $r['_score'] = 0.5 * $popularity + 0.5 * $match;
    }
    unset($r);
    usort($rows, fn($a, $b) => $b['_score'] <=> $a['_score']);
    return $rows;
}

/**
 * Build a scheduled day: arrival/depart timestamps, drive minutes between.
 * @param array<int,array<string,mixed>> $stops
 * @param array{lat:float,lng:float}|null $startAnchor
 * @param array{lat:float,lng:float,drive_radius_s:int}|null $pierAnchor
 * @return array<string,mixed>
 */
function itinerary__schedule_day(array $stops, int $dayStartTs, ?array $startAnchor, ?array $pierAnchor = null): array {
    $anchor = $pierAnchor ?: $startAnchor;
    $scheduled = [];
    $cursor = $dayStartTs;
    $prev = $anchor;
    $lunchInserted = false;

    foreach ($stops as $stop) {
        $drive = 0;
        if ($prev) {
            $drive = routing_haversine_seconds(
                ['lat' => (float)$prev['lat'], 'lng' => (float)$prev['lng']],
                ['lat' => (float)$stop['lat'], 'lng' => (float)$stop['lng']]
            );
        }
        $cursor += $drive;

        // Hours swap: if closed at arrival, try next open window within 4h.
        if (!hours_is_open_at($stop, $cursor)) {
            $nextOpen = hours_next_open_after($stop, $cursor);
            if ($nextOpen !== null && $nextOpen - $cursor <= 4 * 3600) {
                $cursor = $nextOpen;
            }
            // otherwise keep the stop but mark a warning
        }

        $arrive = $cursor;
        $dwell  = max(30, (int)($stop['typical_minutes'] ?? 60)) * 60;
        $depart = $arrive + $dwell;

        $hour = (int)date('G', $arrive);
        if (!$lunchInserted && $hour >= 12 && $hour < 14 && ($stop['category_slug'] ?? '') !== 'food') {
            $scheduled[] = [
                'kind'      => 'lunch',
                'arrival_ts'=> $cursor,
                'depart_ts' => $cursor + ITIN_LUNCH_MIN * 60,
                'drive_s'   => 0,
                'notes'     => 'Lunch window — pick a spot near the path',
            ];
            $cursor += ITIN_LUNCH_MIN * 60;
            $arrive = $cursor;
            $depart = $arrive + $dwell;
            $lunchInserted = true;
        }

        $scheduled[] = [
            'kind'       => 'stop',
            'poi_id'     => (int)$stop['id'],
            'slug'       => (string)$stop['slug'],
            'name'       => (string)$stop['name'],
            'lat'        => (float)$stop['lat'],
            'lng'        => (float)$stop['lng'],
            'category'   => (string)$stop['category_slug'],
            'town'       => (string)$stop['town_name'],
            'arrival_ts' => $arrive,
            'depart_ts'  => $depart,
            'drive_s'    => $drive,
            'open_now'   => hours_is_open_at($stop, $arrive),
        ];
        $cursor = $depart;
        $prev = $stop;
    }

    if ($pierAnchor && $scheduled) {
        $last = end($scheduled);
        if (is_array($last) && isset($last['lat'])) {
            $back = routing_haversine_seconds(
                ['lat' => (float)$last['lat'], 'lng' => (float)$last['lng']],
                ['lat' => $pierAnchor['lat'], 'lng' => $pierAnchor['lng']]
            );
            $scheduled[] = [
                'kind'       => 'return',
                'arrival_ts' => $cursor + $back,
                'depart_ts'  => $cursor + $back,
                'drive_s'    => $back,
                'notes'      => 'Return to pier',
            ];
        }
    }

    return ['stops' => $scheduled];
}

/** @param array<string,mixed> $a @param array<string,mixed> $b */
function itinerary__hav(array $a, array $b): float {
    $R = 6371000.0;
    $dLat = deg2rad((float)$b['lat'] - (float)$a['lat']);
    $dLng = deg2rad((float)$b['lng'] - (float)$a['lng']);
    $h = sin($dLat/2)**2 + cos(deg2rad((float)$a['lat'])) * cos(deg2rad((float)$b['lat'])) * sin($dLng/2)**2;
    return 2 * $R * asin(min(1.0, sqrt($h)));
}

function itinerary__parse_hm(string $hm, int $baseDay): int {
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $hm, $m)) return $baseDay + 9 * 3600;
    return $baseDay + ((int)$m[1]) * 3600 + ((int)$m[2]) * 60;
}
