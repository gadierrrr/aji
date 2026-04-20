<?php
declare(strict_types=1);
require_once APP_ROOT . '/inc/services/access.php';
$user = currentUser();
$isPaid = $user ? access_has_active_grant((int)$user['id']) : false;
$title = 'Pricing — Aji';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-3xl px-6 py-16">
    <h1 class="text-4xl font-serif font-bold text-slate-900">One price. No ads.</h1>

    <?php if ($isPaid): ?>
        <p class="mt-6 rounded-md bg-emerald-50 p-4 text-emerald-900">You already have active access. <a class="underline" href="/map">Open the map</a>.</p>
    <?php endif; ?>

    <div class="mt-10 grid gap-6 sm:grid-cols-2">
        <form class="rounded-xl border border-slate-200 p-6" hx-post="/api/checkout/create.php" hx-swap="none">
            <?= csrfField() ?>
            <input type="hidden" name="tier" value="trip">
            <h2 class="text-xl font-semibold">Single trip</h2>
            <p class="mt-2 text-3xl font-bold">$19</p>
            <p class="mt-2 text-slate-600">Full access for 120 days.</p>
            <button type="submit" class="mt-6 w-full rounded-md bg-ocean-600 py-2 text-sm font-medium text-white hover:bg-ocean-700">Buy $19 trip</button>
        </form>
        <form class="rounded-xl border-2 border-ocean-600 p-6" hx-post="/api/checkout/create.php" hx-swap="none">
            <?= csrfField() ?>
            <input type="hidden" name="tier" value="lifetime">
            <h2 class="text-xl font-semibold">Lifetime</h2>
            <p class="mt-2 text-3xl font-bold">$55</p>
            <p class="mt-2 text-slate-600">Every trip, forever.</p>
            <button type="submit" class="mt-6 w-full rounded-md bg-ocean-600 py-2 text-sm font-medium text-white hover:bg-ocean-700">Buy $55 lifetime</button>
        </form>
    </div>

    <p class="mt-6 text-xs text-slate-500">Payments processed by Stripe. Single-trip expires 120 days after purchase.</p>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
