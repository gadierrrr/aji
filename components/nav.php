<?php $navUser = currentUser(); ?>
<header class="border-b border-slate-200 bg-white">
    <nav class="mx-auto flex max-w-6xl items-center justify-between px-6 py-3">
        <a href="/" class="text-xl font-serif font-bold text-ocean-700">Aji</a>
        <div class="flex items-center gap-4 text-sm">
            <a href="/map" class="hover:text-ocean-700">Map</a>
            <a href="/pricing" class="hover:text-ocean-700">Pricing</a>
            <?php if ($navUser): ?>
                <a href="/account" class="hover:text-ocean-700"><?= h($navUser['name'] ?: $navUser['email']) ?></a>
            <?php else: ?>
                <a href="/auth/google/login.php" class="rounded bg-ocean-600 px-3 py-1.5 text-white hover:bg-ocean-700">Sign in</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
