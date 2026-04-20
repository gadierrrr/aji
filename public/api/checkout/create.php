<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/stripe.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(['error' => 'method not allowed'], 405);
}
requireCsrf();
$user = requireAuth();

try {
    $tier = validate_enum($_POST['tier'] ?? '', ['trip','lifetime']);
} catch (ValidationException $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}

$priceEnv = $tier === 'trip' ? 'STRIPE_PRICE_TRIP' : 'STRIPE_PRICE_LIFETIME';
$priceId  = env($priceEnv);
if ($priceId === null) jsonResponse(['error' => "missing {$priceEnv}"], 500);

$appUrl = env('APP_URL', 'http://127.0.0.1:8082');

try {
    $session = stripe_create_checkout_session([
        'mode' => 'payment',
        'payment_method_types[0]' => 'card',
        'line_items[0][price]' => $priceId,
        'line_items[0][quantity]' => 1,
        'customer_email' => (string)$user['email'],
        'client_reference_id' => (string)$user['id'],
        'metadata[user_id]' => (string)$user['id'],
        'metadata[tier]' => $tier,
        'payment_intent_data[metadata][user_id]' => (string)$user['id'],
        'payment_intent_data[metadata][tier]'    => $tier,
        'success_url' => $appUrl . '/checkout-success?sid={CHECKOUT_SESSION_ID}',
        'cancel_url'  => $appUrl . '/pricing',
    ]);
} catch (Throwable $e) {
    error_log('checkout create failed: ' . $e->getMessage());
    jsonResponse(['error' => 'checkout unavailable'], 502);
}

if (isHtmx()) {
    header('HX-Redirect: ' . (string)$session['url']);
    exit;
}
jsonResponse(['url' => (string)$session['url']]);
