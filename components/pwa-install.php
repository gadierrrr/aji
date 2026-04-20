<?php declare(strict_types=1); ?>
<section class="rounded-xl border border-slate-200 bg-white p-4">
    <h3 class="text-sm font-semibold">Offline regions</h3>
    <p class="mt-1 text-xs text-slate-500">Download a region to use Aji without a data connection.</p>
    <div class="mt-3 flex flex-wrap gap-2 text-xs">
        <?php foreach (['metro','east','west','islands'] as $slug): ?>
            <button type="button"
                    class="rounded-md border border-slate-300 px-2 py-1 hover:bg-slate-50"
                    data-region="<?= h($slug) ?>"
                    onclick="window.ajiDownloadRegion && window.ajiDownloadRegion('<?= h($slug) ?>').then(()=>this.textContent=this.textContent+' ✓').catch(e=>this.textContent='failed')">
                <?= h(ucfirst($slug)) ?>
            </button>
        <?php endforeach; ?>
    </div>
</section>
