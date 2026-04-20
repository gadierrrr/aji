<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';

$user = requireAdmin2fa();

$stats = [
    'pois'   => (int)(queryOne("SELECT COUNT(*) c FROM pois")['c'] ?? 0),
    'draft'  => (int)(queryOne("SELECT COUNT(*) c FROM pois WHERE status='draft'")['c'] ?? 0),
    'seeds'  => (int)(queryOne("SELECT COUNT(*) c FROM seed_pins WHERE disposition='pending'")['c'] ?? 0),
    'users'  => (int)(queryOne("SELECT COUNT(*) c FROM users")['c'] ?? 0),
    'grants' => (int)(queryOne("SELECT COUNT(*) c FROM access_grants WHERE revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?)", [time()])['c'] ?? 0),
];

$title = 'Admin — Aji';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-5xl px-6 py-10">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Admin</h1>
        <nav class="flex gap-4 text-sm">
            <a class="text-ocean-700 hover:underline" href="/admin/pois.php">POIs</a>
            <a class="text-ocean-700 hover:underline" href="/admin/seeds.php">Seeds</a>
        </nav>
    </div>
    <dl class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
        <?php foreach ($stats as $k => $v): ?>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <dt class="text-xs uppercase text-slate-500"><?= h($k) ?></dt>
                <dd class="mt-1 text-2xl font-semibold"><?= (int)$v ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
