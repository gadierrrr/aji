<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/services/audit.php';

$user = requireAdmin2fa();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $id = validate_int($_POST['id'] ?? 0, 1);
    $next = validate_enum($_POST['status'] ?? '', ['draft','published','archived']);
    execute('UPDATE pois SET status = ?, updated_at = ? WHERE id = ?', [$next, time(), $id]);
    audit_log('poi.status_change', (int)$user['id'], 'poi', $id, ['status' => $next]);
    redirect('/admin/pois.php');
}

$status = validate_enum($_GET['status'] ?? 'draft', ['draft','published','archived']);
$rows = query("
    SELECT p.id, p.slug, p.name, p.status, p.updated_at,
           t.name AS town_name, c.name AS category_name
    FROM pois p
    JOIN towns t ON t.id = p.town_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.status = ?
    ORDER BY p.updated_at DESC
    LIMIT 200
", [$status]);

$title = 'POIs — Admin';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-5xl px-6 py-10">
    <h1 class="text-2xl font-semibold">POIs</h1>
    <nav class="mt-4 flex gap-2 text-sm">
        <?php foreach (['draft','published','archived'] as $s): ?>
            <a class="rounded-md border px-3 py-1 <?= $s===$status?'border-ocean-600 text-ocean-700':'border-slate-300' ?>"
               href="?status=<?= h($s) ?>"><?= h($s) ?></a>
        <?php endforeach; ?>
    </nav>

    <table class="mt-6 w-full text-sm">
        <thead class="text-left text-xs uppercase text-slate-500">
            <tr><th class="py-2">Name</th><th>Category</th><th>Town</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="border-t border-slate-200">
                    <td class="py-2">
                        <a class="text-ocean-700 hover:underline" href="/poi/<?= h((string)$r['slug']) ?>"><?= h((string)$r['name']) ?></a>
                    </td>
                    <td><?= h((string)$r['category_name']) ?></td>
                    <td><?= h((string)$r['town_name']) ?></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <select name="status" class="rounded-md border-slate-300 text-xs">
                                <?php foreach (['draft','published','archived'] as $s): ?>
                                    <option value="<?= h($s) ?>" <?= $s===$r['status']?'selected':'' ?>><?= h($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="rounded-md bg-ocean-600 px-2 py-1 text-xs text-white">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
