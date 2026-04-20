<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE itineraries (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                title      TEXT NOT NULL,
                kind       TEXT NOT NULL CHECK (kind IN ('multi_day','cruise_day')),
                prefs_json TEXT NOT NULL,
                plan_json  TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL
            );
        ");
        $db->exec("CREATE INDEX idx_itin_user ON itineraries(user_id, updated_at);");

        $db->exec("
            CREATE TABLE route_cache (
                key         TEXT PRIMARY KEY,
                duration_s  INTEGER NOT NULL,
                distance_m  INTEGER NOT NULL,
                provider    TEXT NOT NULL,
                cached_at   INTEGER NOT NULL
            );
        ");
        $db->exec("CREATE INDEX idx_route_cache_at ON route_cache(cached_at);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_route_cache_at;');
        $db->exec('DROP TABLE IF EXISTS route_cache;');
        $db->exec('DROP INDEX IF EXISTS idx_itin_user;');
        $db->exec('DROP TABLE IF EXISTS itineraries;');
    },
];
