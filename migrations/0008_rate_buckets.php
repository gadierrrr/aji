<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE rate_buckets (
                key        TEXT PRIMARY KEY,
                tokens     REAL NOT NULL,
                updated_at INTEGER NOT NULL
            );
        ");
        $db->exec("CREATE INDEX idx_rate_buckets_at ON rate_buckets(updated_at);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_rate_buckets_at;');
        $db->exec('DROP TABLE IF EXISTS rate_buckets;');
    },
];
