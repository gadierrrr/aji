<?php
declare(strict_types=1);
/** @var array<string,mixed> $plan */
$days = $plan['days'] ?? [];
if (!empty($plan['warning'])):
?>
    <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900"><?= h((string)$plan['warning']) ?></p>
<?php endif; ?>

<?php if (!$days): ?>
    <p class="p-4 text-sm text-slate-500">No plan yet. Pick your preferences and generate.</p>
<?php else: ?>
    <div class="space-y-6">
    <?php foreach ($days as $i => $day): $stops = $day['stops'] ?? []; ?>
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-semibold">Day <?= (int)$i + 1 ?></h3>
            <?php if (isset($day['pier'])): ?>
                <p class="text-xs text-slate-500">Pier: <?= h((string)$day['pier']) ?> &middot; All aboard <?= h(date('g:i a', (int)$day['all_aboard_ts'])) ?></p>
            <?php endif; ?>
            <ol class="mt-3 divide-y divide-slate-100">
                <?php foreach ($stops as $s):
                    $kind = (string)($s['kind'] ?? 'stop');
                    $t = isset($s['arrival_ts']) ? date('g:i a', (int)$s['arrival_ts']) : '';
                    $driveMin = isset($s['drive_s']) ? (int)round((int)$s['drive_s'] / 60) : 0;
                ?>
                    <li class="flex gap-3 py-3">
                        <div class="w-20 shrink-0 text-sm tabular-nums text-slate-500"><?= h($t) ?></div>
                        <div class="flex-1">
                            <?php if ($kind === 'stop'): ?>
                                <a href="/poi/<?= h((string)$s['slug']) ?>" class="font-medium text-ocean-700 hover:underline"><?= h((string)$s['name']) ?></a>
                                <div class="text-xs text-slate-500">
                                    <?= h((string)$s['category']) ?> &middot; <?= h((string)$s['town']) ?>
                                    <?php if ($driveMin > 0): ?> &middot; <?= $driveMin ?> min drive<?php endif; ?>
                                    <?php if (empty($s['open_now'])): ?> &middot; <span class="text-amber-700">check hours</span><?php endif; ?>
                                </div>
                            <?php elseif ($kind === 'lunch'): ?>
                                <div class="font-medium">Lunch</div>
                                <div class="text-xs text-slate-500"><?= h((string)($s['notes'] ?? '')) ?></div>
                            <?php elseif ($kind === 'return'): ?>
                                <div class="font-medium text-coral-700">Return to pier</div>
                                <div class="text-xs text-slate-500"><?= $driveMin ?> min drive</div>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
