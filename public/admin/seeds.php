<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/audit.php';

$user = requireAdmin2fa();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $id = validate_int($_POST['id'] ?? 0, 1);
    $disp = validate_enum($_POST['disposition'] ?? '', ['pending','kept','dropped','merged','duplicate']);
    execute('UPDATE seed_pins SET disposition = ? WHERE id = ?', [$disp, $id]);
    audit_log('seed.disposition', (int)$user['id'], 'seed_pin', $id, ['disposition' => $disp]);
    redirect('/admin/seeds.php');
}

$rows = query("SELECT id, source, source_name, source_category, lat, lng, disposition
               FROM seed_pins ORDER BY id DESC LIMIT 200");

$title = 'Seeds — Admin';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-5xl px-6 py-10">
    <h1 class="text-2xl font-semibold">Seed pins</h1>
    <p class="mt-2 text-sm text-slate-600">Research-only staging. Dispose of each pin before it ships.</p>
    <?php if (!$rows): ?>
        <p class="mt-6 text-slate-500">No seeds loaded yet. Run <code>scripts/scrape-incumbent.php</code>.</p>
    <?php else: ?>
        <table class="mt-6 w-full text-sm">
            <thead class="text-left text-xs uppercase text-slate-500">
                <tr><th class="py-2">Name</th><th>Source</th><th>Category</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="border-t border-slate-200">
                    <td class="py-2"><?= h((string)$r['source_name']) ?></td>
                    <td><?= h((string)$r['source']) ?></td>
                    <td><?= h((string)($r['source_category'] ?? '')) ?></td>
                    <td><?= h((string)$r['disposition']) ?></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <select name="disposition" class="rounded-md border-slate-300 text-xs">
                                <?php foreach (['pending','kept','dropped','merged','duplicate'] as $s): ?>
                                    <option value="<?= h($s) ?>" <?= $s===$r['disposition']?'selected':'' ?>><?= h($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="rounded-md bg-ocean-600 px-2 py-1 text-xs text-white">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
