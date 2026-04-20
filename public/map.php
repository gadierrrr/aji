<?php
declare(strict_types=1);
$title = 'Map — Aji';
$user = currentUser();
$maptilerKey = env('MAPTILER_API_KEY', '');
require APP_ROOT . '/components/header.php';
?>
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">

<main class="relative h-[calc(100vh-64px)]">
    <div id="map" class="absolute inset-0" data-maptiler-key="<?= h((string)$maptilerKey) ?>"></div>

    <div class="pointer-events-none absolute left-4 right-4 top-4 z-10 flex justify-center sm:justify-start">
        <form class="pointer-events-auto w-full max-w-sm"
              hx-get="/api/pois/search.php"
              hx-trigger="keyup changed delay:300ms, submit"
              hx-target="#search-results"
              hx-swap="innerHTML">
            <input type="search" name="q" placeholder="Search El Morro, kiosko, Piñones…"
                   class="w-full rounded-full border border-slate-300 bg-white/95 px-4 py-2 text-sm shadow-sm focus:border-ocean-500 focus:outline-none">
        </form>
    </div>
    <div id="search-results" class="pointer-events-auto absolute left-4 top-16 z-10 w-full max-w-sm"></div>

    <?php if ((string)$maptilerKey === ''): ?>
        <div class="pointer-events-none absolute bottom-4 left-4 z-10 rounded-md bg-amber-50 px-3 py-1 text-xs text-amber-900 shadow">
            Using OSM raster tiles (MAPTILER_API_KEY not set).
        </div>
    <?php endif; ?>

    <aside id="poi-drawer" class="hidden absolute inset-y-0 right-0 z-20 w-full max-w-md overflow-y-auto bg-white shadow-xl">
        <button id="poi-drawer-close" type="button"
                class="sticky top-0 ml-auto block w-full border-b border-slate-200 bg-white px-4 py-2 text-right text-sm text-slate-600 hover:bg-slate-50">
            Close &times;
        </button>
        <div id="poi-drawer-body"></div>
    </aside>
</main>

<script nonce="<?= h(cspNonce()) ?>" src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script nonce="<?= h(cspNonce()) ?>" src="/assets/js/map.js"></script>

<?php require APP_ROOT . '/components/footer.php'; ?>
