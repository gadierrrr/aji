<?php
declare(strict_types=1);

function googleAuthUrl(string $state): string {
    $params = http_build_query([
        'client_id'     => envRequire('GOOGLE_CLIENT_ID'),
        'redirect_uri'  => envRequire('GOOGLE_REDIRECT_URI'),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ]);
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
}

function googleExchangeCode(string $code): array {
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => envRequire('GOOGLE_CLIENT_ID'),
            'client_secret' => envRequire('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => envRequire('GOOGLE_REDIRECT_URI'),
            'grant_type' => 'authorization_code',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !is_string($body)) {
        throw new RuntimeException("Google token exchange failed: HTTP {$code}");
    }
    $data = json_decode($body, true);
    if (!is_array($data) || empty($data['access_token'])) {
        throw new RuntimeException('Google token response malformed');
    }
    return $data;
}

function googleFetchUser(string $accessToken): array {
    $ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !is_string($body)) {
        throw new RuntimeException("Google userinfo failed: HTTP {$code}");
    }
    $u = json_decode($body, true);
    if (!is_array($u) || empty($u['sub']) || empty($u['email'])) {
        throw new RuntimeException('Google userinfo malformed');
    }
    return $u;
}

function findOrCreateGoogleUser(array $profile): array {
    $sub = (string)$profile['sub'];
    $email = strtolower((string)$profile['email']);
    $name = (string)($profile['name'] ?? '');
    $avatar = (string)($profile['picture'] ?? '');

    $u = queryOne('SELECT * FROM users WHERE google_sub = ?', [$sub]);
    if ($u) return $u;

    $u = queryOne('SELECT * FROM users WHERE email = ?', [$email]);
    if ($u) {
        execute('UPDATE users SET google_sub = ?, name = COALESCE(NULLIF(?, ""), name), avatar_url = ? WHERE id = ?',
            [$sub, $name, $avatar, $u['id']]);
        return queryOne('SELECT * FROM users WHERE id = ?', [$u['id']]);
    }

    execute(
        'INSERT INTO users (email, google_sub, name, avatar_url, created_at) VALUES (?, ?, ?, ?, ?)',
        [$email, $sub, $name, $avatar, time()]
    );
    return queryOne('SELECT * FROM users WHERE id = ?', [lastInsertId()]);
}
