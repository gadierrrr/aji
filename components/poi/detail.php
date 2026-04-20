<?php
declare(strict_types=1);
/** @var array<string,mixed> $poi */
/** @var array<int,array<string,mixed>> $photos */
$hero = $photos[0] ?? null;
?>
<article class="mx-auto max-w-3xl px-6 py-8">
    <nav class="text-xs text-slate-500">
        <a class="hover:underline" href="/map">Map</a>
        <span class="mx-1">/</span>
        <span><?= h((string)$poi['town_name']) ?></span>
    </nav>

    <h1 class="mt-2 text-3xl font-semibold text-slate-900"><?= h((string)$poi['name']) ?></h1>
    <div class="mt-1 flex flex-wrap gap-2 text-xs">
        <span class="rounded-full bg-ocean-50 px-2 py-0.5 text-ocean-700"><?= h((string)$poi['category_name']) ?></span>
        <span class="rounded-full bg-sand-100 px-2 py-0.5 text-slate-700"><?= h((string)$poi['town_name']) ?></span>
        <?php if (!empty($poi['cruise_friendly'])): ?><span class="rounded-full bg-coral-100 px-2 py-0.5 text-coral-700">Cruise-friendly</span><?php endif; ?>
        <?php if (!empty($poi['kid_friendly'])): ?><span class="rounded-full bg-sand-100 px-2 py-0.5 text-slate-700">Kid-friendly</span><?php endif; ?>
        <?php if (!empty($poi['indoor_ok'])): ?><span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700">Indoor OK</span><?php endif; ?>
    </div>

    <?php if ($hero): ?>
        <img class="mt-6 w-full rounded-lg"
             src="<?= h((string)$hero['path']) ?>"
             width="<?= (int)$hero['width'] ?>" height="<?= (int)$hero['height'] ?>"
             alt="<?= h((string)$hero['alt']) ?>" loading="lazy" decoding="async">
    <?php endif; ?>

    <p class="mt-6 text-lg text-slate-700"><?= h((string)$poi['summary']) ?></p>

    <?php if (!empty($poi['body_md'])): ?>
        <div class="prose prose-slate mt-6 max-w-none">
            <?php
            // Minimal markdown: escape then convert newlines to paragraphs.
            $paragraphs = preg_split("/\n\s*\n/", (string)$poi['body_md']) ?: [];
            foreach ($paragraphs as $p) {
                echo '<p>' . nl2br(h(trim($p))) . '</p>';
            }
            ?>
        </div>
    <?php endif; ?>

    <dl class="mt-8 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <?php if (!empty($poi['typical_minutes'])): ?>
            <div><dt class="text-slate-500">Typical time</dt><dd class="font-medium"><?= (int)$poi['typical_minutes'] ?> min</dd></div>
        <?php endif; ?>
        <?php if (isset($poi['price_level']) && $poi['price_level'] !== null): ?>
            <div><dt class="text-slate-500">Price</dt><dd class="font-medium"><?= str_repeat('$', max(1,(int)$poi['price_level'])) ?></dd></div>
        <?php endif; ?>
        <?php if (!empty($poi['phone'])): ?>
            <div><dt class="text-slate-500">Phone</dt><dd class="font-medium"><?= h((string)$poi['phone']) ?></dd></div>
        <?php endif; ?>
        <?php if (!empty($poi['website'])): ?>
            <div><dt class="text-slate-500">Website</dt><dd class="font-medium"><a class="text-ocean-700 hover:underline" target="_blank" rel="nofollow noopener" href="<?= h((string)$poi['website']) ?>"><?= h((string)$poi['website']) ?></a></dd></div>
        <?php endif; ?>
        <?php if (!empty($poi['parking_notes'])): ?>
            <div class="sm:col-span-2"><dt class="text-slate-500">Parking</dt><dd><?= h((string)$poi['parking_notes']) ?></dd></div>
        <?php endif; ?>
        <?php if (!empty($poi['safety_notes'])): ?>
            <div class="sm:col-span-2"><dt class="text-slate-500">Good to know</dt><dd><?= h((string)$poi['safety_notes']) ?></dd></div>
        <?php endif; ?>
    </dl>
</article>
