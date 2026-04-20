<?php
declare(strict_types=1);
$user = requireAuth();
$title = 'Account — Aji';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-2xl px-6 py-12">
    <h1 class="text-3xl font-semibold">Account</h1>
    <dl class="mt-6 space-y-2 text-slate-700">
        <div><dt class="inline font-medium">Email:</dt> <dd class="inline"><?= h($user['email']) ?></dd></div>
        <div><dt class="inline font-medium">Name:</dt> <dd class="inline"><?= h($user['name'] ?? '—') ?></dd></div>
    </dl>
    <form method="post" action="/logout" class="mt-8">
        <?= csrfField() ?>
        <a href="/logout" class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-50">Sign out</a>
    </form>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
