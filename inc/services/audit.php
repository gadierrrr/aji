<?php
declare(strict_types=1);

/** @param array<string,mixed> $meta */
function audit_log(string $action, ?int $actorUserId = null, ?string $targetType = null, ?int $targetId = null, array $meta = []): void {
    execute(
        "INSERT INTO audit_log (actor_user_id, action, target_type, target_id, meta_json, ip, ua, at)
         VALUES (?,?,?,?,?,?,?,?)",
        [
            $actorUserId,
            $action,
            $targetType,
            $targetId,
            $meta ? json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
            time(),
        ]
    );
}
