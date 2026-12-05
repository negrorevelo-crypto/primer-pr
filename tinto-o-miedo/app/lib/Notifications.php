<?php
declare(strict_types=1);

/** Aviso dentro de la app. dedupe_key evita duplicados cuando la tarea programada repite trabajo. */
function notify(int $userId, string $kind, string $body, ?string $link = null, ?string $dedupe = null): void
{
    q(
        'INSERT IGNORE INTO notifications (user_id, kind, body, link, dedupe_key, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$userId, $kind, mb_substr($body, 0, 300), $link, $dedupe, nowUtc()]
    );
}

function unreadCount(int $userId): int
{
    try {
        return (int) scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    } catch (Throwable) {
        return 0;
    }
}

function listNotifications(int $userId, int $limit = 60): array
{
    return q(
        'SELECT id, kind, body, link, created_at, read_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
        [$userId]
    )->fetchAll();
}

function markAllRead(int $userId): void
{
    q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [nowUtc(), $userId]);
}
