<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        // users.totp_secret already exists from 0001_init.
        $db->exec("ALTER TABLE users ADD COLUMN totp_verified_at INTEGER;");
        $db->exec("ALTER TABLE users ADD COLUMN totp_enrolled_at INTEGER;");
    },
    'down' => function (SQLite3 $db): void {
        // SQLite < 3.35 cannot DROP COLUMN; rebuild table to revert.
        $db->exec("BEGIN");
        $db->exec("
            CREATE TABLE users_new (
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
            INSERT INTO users_new (id,email,google_sub,name,avatar_url,is_admin,totp_secret,created_at,last_login_at)
            SELECT id,email,google_sub,name,avatar_url,is_admin,totp_secret,created_at,last_login_at FROM users;
        ");
        $db->exec("DROP TABLE users;");
        $db->exec("ALTER TABLE users_new RENAME TO users;");
        $db->exec("COMMIT");
    },
];
