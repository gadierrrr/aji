<?php
declare(strict_types=1);
/** @var array<int,array<string,mixed>> $results */
/** @var string $query */
?>
<ul class="divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
<?php if (!$results): ?>
    <li class="p-4 text-sm text-slate-500">No matches for &ldquo;<?= h($query) ?>&rdquo;.</li>
<?php else: foreach ($results as $r): ?>
    <li class="p-3">
        <a class="block hover:bg-slate-50" href="/poi/<?= h((string)$r['slug']) ?>">
            <div class="font-medium text-ocean-700"><?= h((string)$r['name']) ?></div>
            <div class="text-xs text-slate-500"><?= h((string)$r['category_name']) ?> &middot; <?= h((string)$r['town_name']) ?></div>
            <?php if (!empty($r['summary'])): ?>
                <p class="mt-1 text-sm text-slate-600 line-clamp-2"><?= h((string)$r['summary']) ?></p>
            <?php endif; ?>
        </a>
    </li>
<?php endforeach; endif; ?>
</ul>
