<?php
declare(strict_types=1);

/**
 * SQLite-backed token bucket. Keys are '{ip}:{endpoint}' or 'u{uid}:{endpoint}'.
 *
 * rate_consume($key, cost=1, rate=N tokens/sec, burst=cap)
 *   true  → request allowed, tokens decremented
 *   false → denied
 */
function rate_consume(string $key, float $cost, float $rate, float $burst): bool {
    $now = microtime(true);
    $db = getDB();

    $db->exec('BEGIN IMMEDIATE');
    try {
        $row = queryOne('SELECT tokens, updated_at FROM rate_buckets WHERE key = ?', [$key]);
        if ($row === null) {
            $tokens = $burst - $cost;
            if ($tokens < 0) { $db->exec('COMMIT'); return false; }
            execute('INSERT INTO rate_buckets (key, tokens, updated_at) VALUES (?,?,?)',
                [$key, $tokens, (int)$now]);
            $db->exec('COMMIT');
            return true;
        }
        $elapsed = max(0.0, $now - (int)$row['updated_at']);
        $tokens = min($burst, (float)$row['tokens'] + $elapsed * $rate);
        if ($tokens < $cost) {
            execute('UPDATE rate_buckets SET tokens = ?, updated_at = ? WHERE key = ?',
                [$tokens, (int)$now, $key]);
            $db->exec('COMMIT');
            return false;
        }
        $tokens -= $cost;
        execute('UPDATE rate_buckets SET tokens = ?, updated_at = ? WHERE key = ?',
            [$tokens, (int)$now, $key]);
        $db->exec('COMMIT');
        return true;
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        // Fail open: under DB contention, prefer serving to blocking.
        return true;
    }
}

function rate_client_ip(): string {
    // Trust only REMOTE_ADDR by default; reverse proxy headers can be spoofed.
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return is_string($ip) ? $ip : '0.0.0.0';
}

/**
 * Call at /api/* entry. Anon: 60 req/min burst 30. Auth: 180 req/min burst 60.
 * Returns true if allowed. On deny, emits 429 and exits.
 */
function rate_enforce_api(string $endpoint): void {
    $userId = $_SESSION['user_id'] ?? null;
    if (is_int($userId)) {
        $key = "u{$userId}:{$endpoint}";
        $rate = 3.0; $burst = 60.0;
    } else {
        $key = rate_client_ip() . ":{$endpoint}";
        $rate = 1.0; $burst = 30.0;
    }
    if (!rate_consume($key, 1.0, $rate, $burst)) {
        http_response_code(429);
        header('Retry-After: 30');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'rate limited']);
        exit;
    }
}
