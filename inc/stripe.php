<?php
declare(strict_types=1);

/**
 * Lightweight Stripe client (no Composer dep).
 *
 * - stripe_verify_webhook_signature: constant-time HMAC check of the
 *   Stripe-Signature header against the raw request body.
 * - stripe_create_checkout_session: direct HTTPS POST to Stripe's
 *   /v1/checkout/sessions with form-encoded params.
 *
 * If we later need more of the API surface, swap to stripe-php.
 */

const STRIPE_SIG_TOLERANCE = 300; // 5 minutes

/**
 * @param string $payload raw request body
 * @param string $header  value of Stripe-Signature
 * @param string $secret  whsec_...
 * @throws RuntimeException on bad signature
 * @return array<string,mixed> the decoded event
 */
function stripe_verify_webhook_signature(string $payload, string $header, string $secret): array {
    $parts = [];
    foreach (explode(',', $header) as $pair) {
        [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
        $parts[trim($k)][] = trim($v);
    }
    $ts = (int)($parts['t'][0] ?? 0);
    $sigs = $parts['v1'] ?? [];
    if (!$ts || !$sigs) throw new RuntimeException('bad signature header');

    if (abs(time() - $ts) > STRIPE_SIG_TOLERANCE) {
        throw new RuntimeException('signature timestamp outside tolerance');
    }

    $signed = $ts . '.' . $payload;
    $expected = hash_hmac('sha256', $signed, $secret);
    $ok = false;
    foreach ($sigs as $sig) {
        if (hash_equals($expected, $sig)) { $ok = true; break; }
    }
    if (!$ok) throw new RuntimeException('signature mismatch');

    $decoded = json_decode($payload, true);
    if (!is_array($decoded)) throw new RuntimeException('bad json');
    return $decoded;
}

/**
 * Helper for tests + local webhook replay testing: produce a valid
 * Stripe-Signature header for a payload using our secret.
 */
function stripe_sign_payload(string $payload, string $secret, ?int $ts = null): string {
    $ts = $ts ?? time();
    $sig = hash_hmac('sha256', $ts . '.' . $payload, $secret);
    return "t={$ts},v1={$sig}";
}

/**
 * Create a Checkout Session via the Stripe REST API. Returns decoded JSON.
 * @param array<string,string|int> $params form-encoded params, e.g.
 *     ['mode' => 'payment', 'line_items[0][price]' => 'price_X', ...]
 * @return array<string,mixed>
 */
function stripe_create_checkout_session(array $params): array {
    $secret = envRequire('STRIPE_SECRET_KEY');
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params, '', '&', PHP_QUERY_RFC3986),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret,
            'Stripe-Version: 2024-06-20',
        ],
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false) throw new RuntimeException("stripe call failed: {$err}");
    $data = json_decode((string)$body, true);
    if (!is_array($data) || $code >= 400) {
        $msg = $data['error']['message'] ?? 'unknown stripe error';
        throw new RuntimeException("stripe {$code}: {$msg}");
    }
    return $data;
}
