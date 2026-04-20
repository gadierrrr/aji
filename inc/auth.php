<?php
declare(strict_types=1);

function currentUser(): ?array {
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) return null;
    $u = queryOne('SELECT * FROM users WHERE id = ?', [$id]);
    return $u ?: null;
}

function requireAuth(): array {
    $u = currentUser();
    if ($u === null) {
        $_SESSION['post_login_redirect'] = $_SERVER['REQUEST_URI'] ?? '/';
        if (isHtmx()) {
            header('HX-Redirect: /auth/google/login.php');
            exit;
        }
        redirect('/auth/google/login.php');
    }
    return $u;
}

function requirePaid(): array {
    require_once APP_ROOT . '/inc/services/access.php';
    require_once APP_ROOT . '/inc/jwt.php';

    $user = requireAuth();
    if (access_has_active_grant((int)$user['id'])) {
        access_set_cookie((int)$user['id']);
        return $user;
    }
    $jwt = $_COOKIE['aji_access'] ?? '';
    if (is_string($jwt) && $jwt !== '' && jwt_verify_access_token($jwt, (int)$user['id'])) {
        return $user;
    }

    if (isHtmx()) {
        header('HX-Redirect: /pricing');
        exit;
    }
    redirect('/pricing');
}

function requireAdmin(): array {
    $u = requireAuth();
    if ((int)($u['is_admin'] ?? 0) !== 1) {
        http_response_code(403);
        exit('403 Forbidden');
    }
    return $u;
}

function requireAdmin2fa(): array {
    $u = requireAdmin();
    $verifiedAt = (int)($_SESSION['admin_totp_verified_at'] ?? 0);
    if ($verifiedAt < time() - 8 * 3600) {
        if (isHtmx()) { header('HX-Redirect: /admin/2fa.php'); exit; }
        redirect('/admin/2fa.php');
    }
    return $u;
}

function loginUser(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    execute('UPDATE users SET last_login_at = ? WHERE id = ?', [time(), $userId]);
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}
