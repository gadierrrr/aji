<?php
declare(strict_types=1);

/**
 * Minimal HS256 JWT. Not a general implementation — scoped to our paid-access
 * cookie. No dependencies.
 */

function jwt_b64url_encode(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function jwt_b64url_decode(string $s): string {
    $pad = strlen($s) % 4;
    if ($pad) $s .= str_repeat('=', 4 - $pad);
    $out = base64_decode(strtr($s, '-_', '+/'), true);
    return $out === false ? '' : $out;
}

function jwt__secret(): string {
    $s = env('JWT_SECRET');
    if ($s === null || strlen($s) < 16) {
        throw new RuntimeException('JWT_SECRET missing or too short');
    }
    return $s;
}

function jwt_mint_access_token(int $userId, string $scope, int $ttlSeconds = 86400): string {
    $now = time();
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload = [
        'sub'   => $userId,
        'scope' => $scope,
        'iat'   => $now,
        'exp'   => $now + $ttlSeconds,
    ];
    $h = jwt_b64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES) ?: '');
    $p = jwt_b64url_encode(json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '');
    $sig = hash_hmac('sha256', "{$h}.{$p}", jwt__secret(), true);
    return "{$h}.{$p}." . jwt_b64url_encode($sig);
}

/** @return array<string,mixed>|null */
function jwt_verify_access_token(string $token, ?int $expectedUserId = null): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$h, $p, $s] = $parts;
    $expected = hash_hmac('sha256', "{$h}.{$p}", jwt__secret(), true);
    $given = jwt_b64url_decode($s);
    if (!hash_equals($expected, $given)) return null;

    $payload = json_decode(jwt_b64url_decode($p), true);
    if (!is_array($payload)) return null;
    if (($payload['exp'] ?? 0) < time()) return null;
    if ($expectedUserId !== null && (int)($payload['sub'] ?? 0) !== $expectedUserId) return null;
    return $payload;
}
