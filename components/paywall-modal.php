<?php declare(strict_types=1); ?>
<div id="paywall-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
     role="dialog" aria-modal="true" aria-labelledby="paywall-title">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <h2 id="paywall-title" class="text-xl font-semibold">This is a paid feature</h2>
        <p class="mt-2 text-sm text-slate-600">
            Aji is $19 single-trip or $55 lifetime — no ads, no subscription.
        </p>
        <div class="mt-6 flex gap-2">
            <a href="/pricing" class="flex-1 rounded-md bg-ocean-600 py-2 text-center text-sm font-medium text-white hover:bg-ocean-700">See plans</a>
            <button type="button"
                    class="flex-1 rounded-md border border-slate-300 py-2 text-sm"
                    onclick="document.getElementById('paywall-modal').classList.add('hidden')">
                Maybe later
            </button>
        </div>
    </div>
</div>
