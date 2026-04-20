<?php
declare(strict_types=1);

/**
 * RFC 6238 TOTP (30-sec step, 6 digits, SHA-1). Zero-dep.
 */

function totp_generate_secret(int $bytes = 20): string {
    return totp_base32_encode(random_bytes($bytes));
}

function totp_code(string $secret, ?int $ts = null, int $step = 30, int $digits = 6): string {
    $ts = $ts ?? time();
    $counter = intdiv($ts, $step);
    $key = totp_base32_decode($secret);
    // Pack counter as 8-byte big-endian.
    $bin = "";
    for ($i = 7; $i >= 0; $i--) {
        $bin = chr($counter & 0xff) . $bin;
        $counter >>= 8;
    }
    $hash = hash_hmac('sha1', $bin, $key, true);
    $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
    $code = ((ord($hash[$offset])   & 0x7f) << 24)
          | ((ord($hash[$offset+1]) & 0xff) << 16)
          | ((ord($hash[$offset+2]) & 0xff) << 8)
          |  (ord($hash[$offset+3]) & 0xff);
    $mod = 10 ** $digits;
    return str_pad((string)($code % $mod), $digits, '0', STR_PAD_LEFT);
}

/** Verify with ±1 step drift tolerance. */
function totp_verify(string $secret, string $code, int $window = 1, ?int $ts = null): bool {
    $ts = $ts ?? time();
    $code = preg_replace('/\D/', '', $code) ?? '';
    if (strlen($code) !== 6) return false;
    for ($d = -$window; $d <= $window; $d++) {
        if (hash_equals(totp_code($secret, $ts + $d * 30), $code)) return true;
    }
    return false;
}

function totp_provisioning_uri(string $secret, string $label, string $issuer): string {
    $q = http_build_query([
        'secret' => $secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ]);
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label) . '?' . $q;
}

function totp_base32_encode(string $bin): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $out = ''; $buffer = 0; $bits = 0;
    for ($i = 0, $n = strlen($bin); $i < $n; $i++) {
        $buffer = ($buffer << 8) | ord($bin[$i]);
        $bits += 8;
        while ($bits >= 5) {
            $bits -= 5;
            $out .= $alphabet[($buffer >> $bits) & 0x1f];
        }
    }
    if ($bits > 0) $out .= $alphabet[($buffer << (5 - $bits)) & 0x1f];
    return $out;
}

function totp_base32_decode(string $b32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32) ?? '');
    $out = ''; $buffer = 0; $bits = 0;
    for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
        $v = strpos($alphabet, $b32[$i]);
        if ($v === false) continue;
        $buffer = ($buffer << 5) | $v;
        $bits += 5;
        if ($bits >= 8) {
            $bits -= 8;
            $out .= chr(($buffer >> $bits) & 0xff);
        }
    }
    return $out;
}
