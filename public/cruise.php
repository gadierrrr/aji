<?php
declare(strict_types=1);
$title = 'Cruise day — Aji';
$user = currentUser();
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-4xl px-6 py-10">
    <h1 class="text-3xl font-semibold">Cruise-day plan</h1>
    <p class="mt-2 text-slate-600">Tell us your pier and ship schedule. We'll keep the plan inside a 30-minute radius and back at the pier 45 minutes before all-aboard.</p>

    <div class="mt-8 grid gap-6 md:grid-cols-2">
        <?php require APP_ROOT . '/components/cruise/form.php'; ?>
        <div id="cruise-plan" class="min-h-[10rem]">
            <p class="p-4 text-sm text-slate-500">Plan appears here.</p>
        </div>
    </div>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
