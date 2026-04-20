<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE audit_log (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER REFERENCES users(id),
                action        TEXT NOT NULL,
                target_type   TEXT,
                target_id     INTEGER,
                meta_json     TEXT,
                ip            TEXT,
                ua            TEXT,
                at            INTEGER NOT NULL
            );
        ");
        $db->exec("CREATE INDEX idx_audit_actor ON audit_log(actor_user_id, at);");
        $db->exec("CREATE INDEX idx_audit_action ON audit_log(action, at);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_audit_action;');
        $db->exec('DROP INDEX IF EXISTS idx_audit_actor;');
        $db->exec('DROP TABLE IF EXISTS audit_log;');
    },
];
