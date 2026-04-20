<?php
declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
require_once APP_ROOT . '/inc/totp.php';
require_once APP_ROOT . '/inc/services/audit.php';

$user = requireAdmin();

$error = null;
$enrollSecret = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'enroll') {
        $secret = totp_generate_secret();
        $_SESSION['pending_totp_secret'] = $secret;
        $enrollSecret = $secret;
    } elseif ($action === 'confirm') {
        $secret = $_SESSION['pending_totp_secret'] ?? '';
        $code = (string)($_POST['code'] ?? '');
        if (is_string($secret) && $secret !== '' && totp_verify($secret, $code)) {
            execute('UPDATE users SET totp_secret = ?, totp_enrolled_at = ? WHERE id = ?',
                [$secret, time(), (int)$user['id']]);
            unset($_SESSION['pending_totp_secret']);
            $_SESSION['admin_totp_verified_at'] = time();
            audit_log('admin.totp_enrolled', (int)$user['id']);
            redirect('/admin/');
        }
        $error = 'Invalid code.';
        $enrollSecret = $secret;
    } elseif ($action === 'verify') {
        $code = (string)($_POST['code'] ?? '');
        $secret = (string)($user['totp_secret'] ?? '');
        if ($secret !== '' && totp_verify($secret, $code)) {
            $_SESSION['admin_totp_verified_at'] = time();
            execute('UPDATE users SET totp_verified_at = ? WHERE id = ?', [time(), (int)$user['id']]);
            audit_log('admin.totp_verified', (int)$user['id']);
            redirect('/admin/');
        }
        $error = 'Invalid code.';
    }
}

$enrolled = !empty($user['totp_secret']);
$title = 'Admin 2FA';
require APP_ROOT . '/components/header.php';
?>
<main class="mx-auto max-w-md px-6 py-10">
    <h1 class="text-2xl font-semibold">Admin 2FA</h1>

    <?php if ($error): ?>
        <p class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if (!$enrolled && !$enrollSecret): ?>
        <form method="post" class="mt-6 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="enroll">
            <p class="text-sm text-slate-600">You don't have TOTP set up. Click enroll to generate a secret.</p>
            <button class="rounded-md bg-ocean-600 px-4 py-2 text-sm font-medium text-white">Enroll</button>
        </form>
    <?php elseif ($enrollSecret): ?>
        <div class="mt-6 space-y-4">
            <p class="text-sm text-slate-600">Scan this secret in your authenticator (Google Authenticator, 1Password, Authy):</p>
            <pre class="overflow-x-auto rounded bg-slate-100 p-3 text-xs"><?= h($enrollSecret) ?></pre>
            <p class="text-xs text-slate-500">otpauth URI: <?= h(totp_provisioning_uri($enrollSecret, (string)$user['email'], 'Aji')) ?></p>
            <form method="post" class="space-y-3">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="confirm">
                <label class="block">
                    <span class="text-sm font-medium">6-digit code</span>
                    <input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code"
                           class="mt-1 w-full rounded-md border-slate-300 tracking-widest" required>
                </label>
                <button class="rounded-md bg-ocean-600 px-4 py-2 text-sm font-medium text-white">Confirm</button>
            </form>
        </div>
    <?php else: ?>
        <form method="post" class="mt-6 space-y-3">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="verify">
            <label class="block">
                <span class="text-sm font-medium">6-digit code</span>
                <input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code"
                       class="mt-1 w-full rounded-md border-slate-300 tracking-widest" required autofocus>
            </label>
            <button class="rounded-md bg-ocean-600 px-4 py-2 text-sm font-medium text-white">Verify</button>
        </form>
    <?php endif; ?>
</main>
<?php require APP_ROOT . '/components/footer.php'; ?>
