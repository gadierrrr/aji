<?php
declare(strict_types=1);

return [
    'up' => function (SQLite3 $db): void {
        $db->exec("
            CREATE TABLE towns (
                id     INTEGER PRIMARY KEY AUTOINCREMENT,
                slug   TEXT UNIQUE NOT NULL,
                name   TEXT NOT NULL,
                region TEXT NOT NULL CHECK (region IN ('metro','east','west','south','central','islands')),
                lat    REAL NOT NULL,
                lng    REAL NOT NULL
            );
        ");
        $db->exec("
            CREATE TABLE categories (
                id   INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                icon TEXT NOT NULL,
                sort INTEGER NOT NULL DEFAULT 100
            );
        ");

        $seedTowns = [
            ['old-san-juan','Old San Juan','metro',18.4663,-66.1165],
            ['san-juan','San Juan','metro',18.4655,-66.1057],
            ['rio-grande','Río Grande','east',18.3801,-65.8311],
            ['luquillo','Luquillo','east',18.3730,-65.7163],
            ['fajardo','Fajardo','east',18.3258,-65.6524],
            ['rincon','Rincón','west',18.3401,-67.2497],
            ['aguadilla','Aguadilla','west',18.4274,-67.1541],
            ['vieques','Vieques','islands',18.1266,-65.4401],
            ['culebra','Culebra','islands',18.3100,-65.3010],
        ];
        $stmt = $db->prepare('INSERT INTO towns (slug,name,region,lat,lng) VALUES (?,?,?,?,?)');
        foreach ($seedTowns as $t) {
            $stmt->bindValue(1,$t[0]); $stmt->bindValue(2,$t[1]); $stmt->bindValue(3,$t[2]);
            $stmt->bindValue(4,$t[3],SQLITE3_FLOAT); $stmt->bindValue(5,$t[4],SQLITE3_FLOAT);
            $stmt->execute(); $stmt->reset();
        }
        $stmt->close();

        $seedCats = [
            ['food','Food & Drink','utensils',10],
            ['beaches','Beaches','waves',20],
            ['history','History & Forts','landmark',30],
            ['nature','Nature & Trails','tree-pine',40],
            ['nightlife','Nightlife','moon',50],
            ['shopping','Shopping','shopping-bag',60],
            ['family','Family','baby',70],
            ['viewpoint','Viewpoints','mountain',80],
        ];
        $stmt = $db->prepare('INSERT INTO categories (slug,name,icon,sort) VALUES (?,?,?,?)');
        foreach ($seedCats as $c) {
            $stmt->bindValue(1,$c[0]); $stmt->bindValue(2,$c[1]); $stmt->bindValue(3,$c[2]);
            $stmt->bindValue(4,$c[3],SQLITE3_INTEGER);
            $stmt->execute(); $stmt->reset();
        }
        $stmt->close();
    },
    'down' => function (SQLite3 $db): void {
        $db->exec('DROP TABLE IF EXISTS categories;');
        $db->exec('DROP TABLE IF EXISTS towns;');
    },
];
