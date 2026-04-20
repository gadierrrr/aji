<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/itinerary.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(['error' => 'method not allowed'], 405);
}
requireCsrf();

try {
    $days   = validate_int($_POST['days'] ?? 3, 1, 7);
    $region = validate_enum($_POST['region'] ?? 'metro', ['metro','east','west','south','central','islands']);
    $pace   = validate_enum($_POST['pace'] ?? 'balanced', ['relaxed','balanced','packed']);
    $raw    = $_POST['interests'] ?? [];
    if (!is_array($raw)) $raw = [];
    $allowedCats = ['food','beaches','history','nature','nightlife','shopping','family','viewpoint'];
    $interests = [];
    foreach ($raw as $r) {
        if (is_string($r) && in_array($r, $allowedCats, true)) $interests[] = $r;
    }
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$plan = itinerary_generate([
    'kind' => 'multi_day',
    'days' => $days,
    'region' => $region,
    'pace' => $pace,
    'interests' => $interests,
]);

if (isHtmx()) {
    header('Content-Type: text/html; charset=utf-8');
    require APP_ROOT . '/components/itinerary/day-plan.php';
    exit;
}
jsonResponse($plan);
