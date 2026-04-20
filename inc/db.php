<?php
declare(strict_types=1);

function getDB(): SQLite3 {
    static $db = null;
    if ($db !== null) return $db;

    $path = env('DB_PATH', './data/aji.db');
    if ($path !== null && $path[0] !== '/') {
        $path = APP_ROOT . '/' . ltrim($path, './');
    }
    $dir = dirname((string)$path);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException("DB dir not writable: {$dir}");
    }

    $db = new SQLite3((string)$path);
    $db->enableExceptions(true);
    $db->busyTimeout(5000);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('PRAGMA foreign_keys=ON');
    $mode = strtolower((string)$db->querySingle('PRAGMA journal_mode'));
    if ($mode !== 'wal') {
        $db->exec('PRAGMA journal_mode=WAL');
    }
    return $db;
}

/** @param array<int|string,mixed> $params */
function bindParams(SQLite3Stmt $stmt, array $params): void {
    foreach ($params as $key => $value) {
        $k = is_int($key) ? $key + 1 : $key;
        if (is_int($value))      $stmt->bindValue($k, $value, SQLITE3_INTEGER);
        elseif (is_float($value)) $stmt->bindValue($k, $value, SQLITE3_FLOAT);
        elseif (is_null($value))  $stmt->bindValue($k, null, SQLITE3_NULL);
        elseif (is_bool($value))  $stmt->bindValue($k, $value ? 1 : 0, SQLITE3_INTEGER);
        else                      $stmt->bindValue($k, (string)$value, SQLITE3_TEXT);
    }
}

/**
 * @param array<int|string,mixed> $params
 * @return array<int,array<string,mixed>>
 */
function query(string $sql, array $params = []): array {
    $stmt = getDB()->prepare($sql);
    if (!$stmt) throw new RuntimeException('prepare failed: ' . $sql);
    bindParams($stmt, $params);
    $res = $stmt->execute();
    if (!$res) throw new RuntimeException('execute failed: ' . $sql);
    $rows = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) $rows[] = $row;
    $stmt->close();
    return $rows;
}

/** @param array<int|string,mixed> $params @return array<string,mixed>|null */
function queryOne(string $sql, array $params = []): ?array {
    $rows = query($sql, $params);
    return $rows[0] ?? null;
}

/** @param array<int|string,mixed> $params */
function execute(string $sql, array $params = []): int {
    $db = getDB();
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('prepare failed: ' . $sql);
    bindParams($stmt, $params);
    $stmt->execute();
    $changes = $db->changes();
    $stmt->close();
    return $changes;
}

function lastInsertId(): int {
    return getDB()->lastInsertRowID();
}
