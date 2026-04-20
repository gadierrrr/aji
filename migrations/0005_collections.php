<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE collections (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                name       TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                UNIQUE(user_id, name)
            );
        ");
        $db->exec("
            CREATE TABLE collection_items (
                collection_id INTEGER NOT NULL REFERENCES collections(id) ON DELETE CASCADE,
                poi_id        INTEGER NOT NULL REFERENCES pois(id) ON DELETE CASCADE,
                added_at      INTEGER NOT NULL,
                PRIMARY KEY (collection_id, poi_id)
            );
        ");
        $db->exec("CREATE INDEX idx_collection_items_poi ON collection_items(poi_id);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_collection_items_poi;');
        $db->exec('DROP TABLE IF EXISTS collection_items;');
        $db->exec('DROP TABLE IF EXISTS collections;');
    },
];
