<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/stripe.php';
require_once APP_ROOT . '/inc/services/access.php';

// Machine-to-machine: no session, no CSRF.
$payload = (string)file_get_contents('php://input');
$sig = (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
$secret = env('STRIPE_WEBHOOK_SECRET');
if ($secret === null) { http_response_code(500); exit('missing webhook secret'); }

try {
    $event = stripe_verify_webhook_signature($payload, $sig, $secret);
} catch (Throwable $e) {
    http_response_code(400);
    exit('bad signature: ' . $e->getMessage());
}

$eventId = (string)($event['id'] ?? '');
$type    = (string)($event['type'] ?? '');
if ($eventId === '' || $type === '') { http_response_code(400); exit('malformed event'); }

// Replay protection via unique event_id. INSERT OR IGNORE returns 0 changes
// if we've already seen this id -> respond 200 and do nothing.
$changes = execute(
    'INSERT OR IGNORE INTO stripe_events (event_id, type, payload_json, received_at) VALUES (?,?,?,?)',
    [$eventId, $type, json_encode($event['data']['object'] ?? []) ?: '{}', time()]
);
if ($changes === 0) {
    http_response_code(200);
    exit('duplicate');
}

try {
    if ($type === 'checkout.session.completed') {
        $obj = $event['data']['object'] ?? [];
        $userId = (int)($obj['metadata']['user_id'] ?? 0);
        $tier   = (string)($obj['metadata']['tier'] ?? '');
        $amount = (int)($obj['amount_total'] ?? 0);
        $sessionId = (string)($obj['id'] ?? '');
        if ($userId > 0 && in_array($tier, ['trip','lifetime'], true)) {
            $expires = $tier === 'trip' ? time() + 120 * 86400 : null;
            access_grant(
                userId: $userId,
                tier: $tier,
                source: 'stripe',
                stripeSessionId: $sessionId !== '' ? $sessionId : null,
                amountCents: $amount,
                expiresAt: $expires,
            );
        }
    }
    execute('UPDATE stripe_events SET processed_at = ? WHERE event_id = ?', [time(), $eventId]);
} catch (Throwable $e) {
    error_log('stripe webhook processing failed: ' . $e->getMessage());
    // Don't 500 — we've already recorded the event. Leaving processed_at null
    // signals that we should reprocess.
}

http_response_code(200);
