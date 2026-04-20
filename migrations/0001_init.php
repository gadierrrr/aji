<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                email         TEXT UNIQUE NOT NULL,
                google_sub    TEXT UNIQUE,
                name          TEXT,
                avatar_url    TEXT,
                is_admin      INTEGER NOT NULL DEFAULT 0,
                totp_secret   TEXT,
                created_at    INTEGER NOT NULL,
                last_login_at INTEGER
            );
        ");
        $db->exec("
            CREATE TABLE access_grants (
                id                INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                tier              TEXT NOT NULL CHECK (tier IN ('trip','lifetime')),
                source            TEXT NOT NULL,
                stripe_session_id TEXT UNIQUE,
                amount_cents      INTEGER NOT NULL,
                granted_at        INTEGER NOT NULL,
                expires_at        INTEGER,
                revoked_at        INTEGER
            );
        ");
        $db->exec("CREATE INDEX idx_access_user ON access_grants(user_id, revoked_at, expires_at);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP TABLE IF EXISTS access_grants;');
        $db->exec('DROP TABLE IF EXISTS users;');
    },
];
