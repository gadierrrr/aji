<?php declare(strict_types=1); ?>
<form id="cruise-form"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
      hx-post="/api/cruise/generate.php"
      hx-target="#cruise-plan"
      hx-swap="innerHTML">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <label class="block">
        <span class="text-sm font-medium">Pier</span>
        <select name="pier" class="mt-1 w-full rounded-md border-slate-300">
            <option value="pan_american">Pan American Pier</option>
            <option value="old_san_juan">Old San Juan Piers</option>
        </select>
    </label>
    <div class="grid grid-cols-2 gap-4">
        <label class="block">
            <span class="text-sm font-medium">Arrival</span>
            <input type="time" name="arrival" value="08:00" class="mt-1 w-full rounded-md border-slate-300">
        </label>
        <label class="block">
            <span class="text-sm font-medium">All aboard</span>
            <input type="time" name="all_aboard" value="17:00" class="mt-1 w-full rounded-md border-slate-300">
        </label>
    </div>
    <fieldset>
        <legend class="text-sm font-medium">Interests</legend>
        <div class="mt-2 flex flex-wrap gap-3 text-sm">
            <?php foreach (['food','history','viewpoint','beaches','shopping'] as $i): ?>
                <label class="inline-flex items-center gap-1">
                    <input type="checkbox" name="interests[]" value="<?= h($i) ?>" checked>
                    <span class="capitalize"><?= h($i) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <button type="submit" class="inline-flex items-center rounded-md bg-coral-600 px-4 py-2 text-sm font-medium text-white hover:bg-coral-700">
        Plan my cruise day
    </button>
</form>
