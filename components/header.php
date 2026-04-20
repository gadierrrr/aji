<?php /** @var string $title */ ?>
<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? 'Aji') ?></title>
    <?= csrfMeta() ?>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="stylesheet" href="/assets/css/tailwind.min.css">
    <script nonce="<?= h(cspNonce()) ?>" src="/assets/js/pwa.js" defer></script>
    <script nonce="<?= h(cspNonce()) ?>" src="https://unpkg.com/htmx.org@2.0.3" crossorigin="anonymous"></script>
    <script nonce="<?= h(cspNonce()) ?>">
        document.addEventListener('htmx:configRequest', (e) => {
            const t = document.querySelector('meta[name="csrf-token"]');
            if (t) e.detail.headers['X-CSRF-Token'] = t.getAttribute('content');
        });
    </script>
</head>
<body class="min-h-full bg-slate-50 text-slate-900 antialiased">
<?php require APP_ROOT . '/components/nav.php'; ?>
