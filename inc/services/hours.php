<?php
declare(strict_types=1);

/**
 * POI hours service. hours_json is an array of windows:
 *   [ {dow: 0-6 (Sun=0), open: "HH:MM", close: "HH:MM"}, ... ]
 * A null/empty hours_json means "assume open" (outdoor site, plaza, beach).
 */

/** @param array<string,mixed> $poi */
function hours_is_open_at(array $poi, int $unixTs): bool {
    $json = $poi['hours_json'] ?? null;
    if (!is_string($json) || trim($json) === '') return true;
    $windows = json_decode($json, true);
    if (!is_array($windows) || !$windows) return true;

    $dow = (int)date('w', $unixTs);
    $hm  = (int)date('H', $unixTs) * 60 + (int)date('i', $unixTs);

    foreach ($windows as $w) {
        if (!is_array($w)) continue;
        if ((int)($w['dow'] ?? -1) !== $dow) continue;
        $open  = hours__hm_to_min((string)($w['open']  ?? '00:00'));
        $close = hours__hm_to_min((string)($w['close'] ?? '23:59'));
        if ($open === null || $close === null) continue;
        // Handle past-midnight windows: close < open means wraps to next day.
        if ($close <= $open) {
            if ($hm >= $open || $hm <= $close) return true;
        } else {
            if ($hm >= $open && $hm <= $close) return true;
        }
    }
    return false;
}

/** @param array<string,mixed> $poi @return int|null unix ts of next open window, null if always open or unknown */
function hours_next_open_after(array $poi, int $unixTs): ?int {
    $json = $poi['hours_json'] ?? null;
    if (!is_string($json) || trim($json) === '') return null;
    $windows = json_decode($json, true);
    if (!is_array($windows) || !$windows) return null;

    for ($i = 0; $i < 8; $i++) {
        $probe = $unixTs + $i * 86400;
        $dow = (int)date('w', $probe);
        foreach ($windows as $w) {
            if (!is_array($w)) continue;
            if ((int)($w['dow'] ?? -1) !== $dow) continue;
            $open = hours__hm_to_min((string)($w['open'] ?? '00:00'));
            if ($open === null) continue;
            $startTs = strtotime(date('Y-m-d', $probe) . ' 00:00') + $open * 60;
            if ($startTs > $unixTs) return $startTs;
        }
    }
    return null;
}

function hours__hm_to_min(string $hm): ?int {
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $hm, $m)) return null;
    $h = (int)$m[1]; $mi = (int)$m[2];
    if ($h < 0 || $h > 24 || $mi < 0 || $mi > 59) return null;
    return $h * 60 + $mi;
}
