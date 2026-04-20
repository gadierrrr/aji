<?php declare(strict_types=1); ?>
<form id="itinerary-form"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
      hx-post="/api/itinerary/generate.php"
      hx-target="#itinerary-plan"
      hx-swap="innerHTML">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <div class="grid grid-cols-2 gap-4">
        <label class="block">
            <span class="text-sm font-medium">Days</span>
            <select name="days" class="mt-1 w-full rounded-md border-slate-300">
                <?php foreach ([1,2,3,4,5,7] as $d): ?>
                    <option value="<?= $d ?>" <?= $d === 3 ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="block">
            <span class="text-sm font-medium">Region</span>
            <select name="region" class="mt-1 w-full rounded-md border-slate-300">
                <option value="metro">San Juan metro</option>
                <option value="east">East (El Yunque, Fajardo)</option>
                <option value="west">West (Rincón, Aguadilla)</option>
                <option value="islands">Vieques / Culebra</option>
            </select>
        </label>
        <label class="block">
            <span class="text-sm font-medium">Pace</span>
            <select name="pace" class="mt-1 w-full rounded-md border-slate-300">
                <option value="relaxed">Relaxed</option>
                <option value="balanced" selected>Balanced</option>
                <option value="packed">Packed</option>
            </select>
        </label>
    </div>
    <fieldset>
        <legend class="text-sm font-medium">Interests</legend>
        <div class="mt-2 flex flex-wrap gap-3 text-sm">
            <?php foreach (['food','beaches','history','nature','nightlife','viewpoint','family'] as $i): ?>
                <label class="inline-flex items-center gap-1">
                    <input type="checkbox" name="interests[]" value="<?= h($i) ?>" <?= in_array($i, ['food','history'], true) ? 'checked' : '' ?>>
                    <span class="capitalize"><?= h($i) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <button type="submit" class="inline-flex items-center rounded-md bg-ocean-600 px-4 py-2 text-sm font-medium text-white hover:bg-ocean-700">
        Generate plan
    </button>
</form>
