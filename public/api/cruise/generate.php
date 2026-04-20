<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/itinerary.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(['error' => 'method not allowed'], 405);
}
requireCsrf();

try {
    $pier       = validate_enum($_POST['pier'] ?? 'pan_american', ['pan_american','old_san_juan']);
    $arrival    = validate_str($_POST['arrival']    ?? '08:00', 5, 4);
    $allAboard  = validate_str($_POST['all_aboard'] ?? '17:00', 5, 4);
    if (!preg_match('/^\d{1,2}:\d{2}$/', $arrival) || !preg_match('/^\d{1,2}:\d{2}$/', $allAboard)) {
        throw new ValidationException('bad time');
    }
    $raw = $_POST['interests'] ?? [];
    if (!is_array($raw)) $raw = [];
    $allowedCats = ['food','beaches','history','nature','nightlife','shopping','family','viewpoint'];
    $interests = [];
    foreach ($raw as $r) {
        if (is_string($r) && in_array($r, $allowedCats, true)) $interests[] = $r;
    }
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$plan = itinerary_generate_cruise([
    'pier' => $pier,
    'arrival' => $arrival,
    'all_aboard' => $allAboard,
    'interests' => $interests,
]);

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    require APP_ROOT . '/components/itinerary/day-plan.php';
    exit;
}
jsonResponse($plan);
