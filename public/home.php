<?php
declare(strict_types=1);
$title = 'Aji — Confident Puerto Rico';
$user = currentUser();
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-3xl px-6 py-20 text-center">
    <h1 class="text-5xl font-serif font-bold text-slate-900">Confident Puerto Rico in 5 days.</h1>
    <p class="mt-6 text-lg text-slate-600">
        Curated itineraries, rich local detail, and a real offline mode for
        first-time visitors. English-first.
    </p>
    <div class="mt-10 flex justify-center gap-3">
        <a href="/map" class="rounded-lg bg-ocean-600 px-5 py-3 text-white hover:bg-ocean-700">Open the map</a>
        <?php if (!$user): ?>
            <a href="/auth/google/login.php" class="rounded-lg border border-slate-300 px-5 py-3 hover:bg-slate-50">Sign in with Google</a>
        <?php else: ?>
            <a href="/account" class="rounded-lg border border-slate-300 px-5 py-3 hover:bg-slate-50">My account</a>
        <?php endif; ?>
    </div>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
