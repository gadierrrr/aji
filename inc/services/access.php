<?php
declare(strict_types=1);

/**
 * Paid-access service. One active grant per user = paid.
 * Trip tier expires at +120 days; lifetime never expires.
 */

function access_has_active_grant(int $userId): bool {
    $row = queryOne("
        SELECT 1 FROM access_grants
        WHERE user_id = ?
          AND revoked_at IS NULL
          AND (expires_at IS NULL OR expires_at > ?)
        LIMIT 1
    ", [$userId, time()]);
    return $row !== null;
}

/** @return array<string,mixed>|null */
function access_active_grant(int $userId): ?array {
    return queryOne("
        SELECT * FROM access_grants
        WHERE user_id = ?
          AND revoked_at IS NULL
          AND (expires_at IS NULL OR expires_at > ?)
        ORDER BY (tier = 'lifetime') DESC, granted_at DESC
        LIMIT 1
    ", [$userId, time()]);
}

function access_grant(
    int $userId,
    string $tier,
    string $source,
    ?string $stripeSessionId,
    int $amountCents,
    ?int $expiresAt
): int {
    if (!in_array($tier, ['trip', 'lifetime'], true)) {
        throw new InvalidArgumentException('bad tier');
    }

    if ($stripeSessionId !== null) {
        $existing = queryOne(
            "SELECT id FROM access_grants WHERE stripe_session_id = ?",
            [$stripeSessionId]
        );
        if ($existing) return (int)$existing['id'];
    }

    execute("
        INSERT INTO access_grants
            (user_id, tier, source, stripe_session_id, amount_cents, granted_at, expires_at)
        VALUES (?,?,?,?,?,?,?)
    ", [$userId, $tier, $source, $stripeSessionId, $amountCents, time(), $expiresAt]);
    return lastInsertId();
}

function access_revoke(int $grantId): void {
    execute("UPDATE access_grants SET revoked_at = ? WHERE id = ? AND revoked_at IS NULL",
        [time(), $grantId]);
}

function access_set_cookie(int $userId): void {
    require_once APP_ROOT . '/inc/jwt.php';
    $jwt = jwt_mint_access_token($userId, 'paid', 86400);
    $secure = !isDev();
    setcookie('aji_access', $jwt, [
        'expires'  => time() + 86400,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
