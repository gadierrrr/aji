<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/access.php';

$user = requireAuth();
$active = access_has_active_grant((int)$user['id']);
if ($active) {
    access_set_cookie((int)$user['id']);
}

$title = 'Welcome to Aji';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-xl px-6 py-16 text-center">
    <?php if ($active): ?>
        <h1 class="text-3xl font-semibold">You're in.</h1>
        <p class="mt-4 text-slate-600">Thanks for buying Aji. Your access is active.</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="/map" class="rounded-md bg-ocean-600 px-5 py-2 text-white">Open the map</a>
            <a href="/itinerary" class="rounded-md border border-slate-300 px-5 py-2">Plan a trip</a>
        </div>
    <?php else: ?>
        <h1 class="text-3xl font-semibold">Almost there</h1>
        <p class="mt-4 text-slate-600">Payment is processing — your access should activate within a minute. Refresh this page.</p>
    <?php endif; ?>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
