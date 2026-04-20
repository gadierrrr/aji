<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE stripe_events (
                event_id     TEXT PRIMARY KEY,
                type         TEXT NOT NULL,
                payload_json TEXT NOT NULL,
                received_at  INTEGER NOT NULL,
                processed_at INTEGER
            );
        ");
        $db->exec("CREATE INDEX idx_stripe_events_type ON stripe_events(type, received_at);");
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP INDEX IF EXISTS idx_stripe_events_type;');
        $db->exec('DROP TABLE IF EXISTS stripe_events;');
    },
];
