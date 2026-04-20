<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE pois (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                slug            TEXT UNIQUE NOT NULL,
                name            TEXT NOT NULL,
                category_id     INTEGER NOT NULL REFERENCES categories(id),
                town_id         INTEGER NOT NULL REFERENCES towns(id),
                lat             REAL NOT NULL,
                lng             REAL NOT NULL,
                summary         TEXT NOT NULL,
                body_md         TEXT NOT NULL,
                price_level     INTEGER CHECK (price_level BETWEEN 0 AND 4),
                typical_minutes INTEGER,
                hours_json      TEXT,
                phone           TEXT,
                website         TEXT,
                google_place_id TEXT UNIQUE,
                parking_notes   TEXT,
                safety_notes    TEXT,
                cruise_friendly INTEGER NOT NULL DEFAULT 0,
                kid_friendly    INTEGER NOT NULL DEFAULT 0,
                indoor_ok       INTEGER NOT NULL DEFAULT 0,
                status          TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published','archived')),
                created_at      INTEGER NOT NULL,
                updated_at      INTEGER NOT NULL
            );
        ");
        $db->exec("CREATE INDEX idx_pois_bbox ON pois(lat, lng) WHERE status='published';");
        $db->exec("CREATE INDEX idx_pois_town ON pois(town_id, status);");
        $db->exec("CREATE INDEX idx_pois_category ON pois(category_id, status);");

        $db->exec("
            CREATE VIRTUAL TABLE pois_fts USING fts5(
                name, summary, body_md, tags,
                content='pois', content_rowid='id',
                tokenize='porter unicode61'
            );
        ");
        $db->exec("
            CREATE TRIGGER pois_ai AFTER INSERT ON pois BEGIN
                INSERT INTO pois_fts(rowid, name, summary, body_md, tags)
                VALUES (new.id, new.name, new.summary, new.body_md, '');
            END;
        ");
        $db->exec("
            CREATE TRIGGER pois_ad AFTER DELETE ON pois BEGIN
                INSERT INTO pois_fts(pois_fts, rowid, name, summary, body_md, tags)
                VALUES ('delete', old.id, old.name, old.summary, old.body_md, '');
            END;
        ");
        $db->exec("
            CREATE TRIGGER pois_au AFTER UPDATE ON pois BEGIN
                INSERT INTO pois_fts(pois_fts, rowid, name, summary, body_md, tags)
                VALUES ('delete', old.id, old.name, old.summary, old.body_md, '');
                INSERT INTO pois_fts(rowid, name, summary, body_md, tags)
                VALUES (new.id, new.name, new.summary, new.body_md, '');
            END;
        ");

        $db->exec("
            CREATE TABLE photos (
                id       INTEGER PRIMARY KEY AUTOINCREMENT,
                poi_id   INTEGER NOT NULL REFERENCES pois(id) ON DELETE CASCADE,
                path     TEXT NOT NULL,
                width    INTEGER NOT NULL,
                height   INTEGER NOT NULL,
                alt      TEXT NOT NULL,
                credit   TEXT,
                sort     INTEGER NOT NULL DEFAULT 100,
                is_hero  INTEGER NOT NULL DEFAULT 0
            );
        ");
        $db->exec("CREATE INDEX idx_photos_poi ON photos(poi_id, sort);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP TRIGGER IF EXISTS pois_au;');
        $db->exec('DROP TRIGGER IF EXISTS pois_ad;');
        $db->exec('DROP TRIGGER IF EXISTS pois_ai;');
        $db->exec('DROP TABLE IF EXISTS pois_fts;');
        $db->exec('DROP INDEX IF EXISTS idx_photos_poi;');
        $db->exec('DROP TABLE IF EXISTS photos;');
        $db->exec('DROP INDEX IF EXISTS idx_pois_category;');
        $db->exec('DROP INDEX IF EXISTS idx_pois_town;');
        $db->exec('DROP INDEX IF EXISTS idx_pois_bbox;');
        $db->exec('DROP TABLE IF EXISTS pois;');
    },
];
