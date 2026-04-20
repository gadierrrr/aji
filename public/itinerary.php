<?php
declare(strict_types=1);
$title = 'Plan your trip — Aji';
$user = currentUser();
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-4xl px-6 py-10">
    <h1 class="text-3xl font-semibold">Plan your Puerto Rico trip</h1>
    <p class="mt-2 text-slate-600">Tell us your days, region, and interests. We'll sketch a plan you can refine.</p>

    <div class="mt-8 grid gap-6 md:grid-cols-2">
        <?php require APP_ROOT . '/components/itinerary/form.php'; ?>
        <div id="itinerary-plan" class="min-h-[10rem]">
            <p class="p-4 text-sm text-slate-500">No plan yet. Generate one on the left.</p>
        </div>
    </div>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
