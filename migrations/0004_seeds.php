<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE seed_pins (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                source          TEXT NOT NULL,
                source_name     TEXT NOT NULL,
                source_category TEXT,
                lat             REAL NOT NULL,
                lng             REAL NOT NULL,
                scraped_at      INTEGER NOT NULL,
                disposition     TEXT NOT NULL DEFAULT 'pending'
                                CHECK (disposition IN ('pending','kept','dropped','merged','duplicate')),
                poi_id          INTEGER REFERENCES pois(id),
                notes           TEXT
            );
        ");
        $db->exec("CREATE INDEX idx_seed_disposition ON seed_pins(disposition);");
        $db->exec("CREATE UNIQUE INDEX idx_seed_dedup ON seed_pins(source, source_name, round(lat,5), round(lng,5));");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_seed_dedup;');
        $db->exec('DROP INDEX IF EXISTS idx_seed_disposition;');
        $db->exec('DROP TABLE IF EXISTS seed_pins;');
    },
];
