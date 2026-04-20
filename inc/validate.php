<?php
declare(strict_types=1);

class ValidationException extends RuntimeException {}

function validate_int(mixed $v, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int {
    if (!is_numeric($v)) throw new ValidationException('not a number');
    $i = (int)$v;
    if ($i < $min || $i > $max) throw new ValidationException("out of range [{$min},{$max}]");
    return $i;
}

function validate_float(mixed $v, float $min = -INF, float $max = INF): float {
    if (!is_numeric($v)) throw new ValidationException('not a number');
    $f = (float)$v;
    if ($f < $min || $f > $max) throw new ValidationException('out of range');
    return $f;
}

/** @param array<int,string> $allowed */
function validate_enum(mixed $v, array $allowed): string {
    if (!is_string($v) || !in_array($v, $allowed, true)) {
        throw new ValidationException('value not allowed');
    }
    return $v;
}

function validate_slug(mixed $v, int $max = 120): string {
    if (!is_string($v) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $v) || strlen($v) > $max) {
        throw new ValidationException('bad slug');
    }
    return $v;
}

function validate_email(mixed $v): string {
    if (!is_string($v)) throw new ValidationException('bad email');
    $v = trim($v);
    if (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 254) {
        throw new ValidationException('bad email');
    }
    return strtolower($v);
}

/** @return array{0:float,1:float} */
function validate_latlng(mixed $lat, mixed $lng): array {
    return [validate_float($lat, -90, 90), validate_float($lng, -180, 180)];
}

function validate_str(mixed $v, int $max = 500, int $min = 0): string {
    if (!is_string($v)) throw new ValidationException('not a string');
    $v = trim($v);
    $len = mb_strlen($v);
    if ($len < $min || $len > $max) throw new ValidationException('bad length');
    return $v;
}
