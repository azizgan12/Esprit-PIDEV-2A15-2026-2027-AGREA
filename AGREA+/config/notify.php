<?php
/**
 * AGREA — in-app notifications and "notify me" watches.
 *
 * Tables are created lazily (CREATE TABLE IF NOT EXISTS) because the project
 * no longer runs a migration chain; database/schema.sql carries the same DDL
 * for fresh installs.
 */

function agrea_ensure_notify_tables(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                notification_id INT NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                kind VARCHAR(40) NOT NULL DEFAULT 'info',
                title VARCHAR(160) NOT NULL,
                body VARCHAR(500) NOT NULL DEFAULT '',
                link VARCHAR(255) NOT NULL DEFAULT '',
                read_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (notification_id),
                KEY idx_notifications_user (user_id, read_at, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS watchers (
                watch_id INT NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                item_type VARCHAR(20) NOT NULL,
                item_id INT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (watch_id),
                UNIQUE KEY uniq_watcher (user_id, item_type, item_id),
                KEY idx_watchers_item (item_type, item_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $error) {
        error_log("AGREA notifications setup: " . $error->getMessage());
    }
    $ready = true;
}

/** Add one notification for a user. */
function agrea_notify(PDO $pdo, int $userId, string $kind, string $title, string $body = "", string $link = ""): void
{
    if ($userId <= 0) {
        return;
    }
    agrea_ensure_notify_tables($pdo);
    $pdo->prepare("INSERT INTO notifications (user_id, kind, title, body, link) VALUES (?, ?, ?, ?, ?)")
        ->execute([
            $userId,
            substr($kind, 0, 40),
            mb_substr($title, 0, 160),
            mb_substr($body, 0, 500),
            mb_substr($link, 0, 255),
        ]);
}

/** Tell every watcher of an item that it became available, then clear the watches. */
function agrea_notify_watchers(PDO $pdo, string $type, int $itemId, string $title, string $body, string $link): int
{
    agrea_ensure_notify_tables($pdo);
    $stmt = $pdo->prepare("SELECT user_id FROM watchers WHERE item_type = ? AND item_id = ?");
    $stmt->execute([$type, $itemId]);
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($users as $userId) {
        agrea_notify($pdo, (int)$userId, "watch", $title, $body, $link);
    }
    if ($users) {
        $pdo->prepare("DELETE FROM watchers WHERE item_type = ? AND item_id = ?")->execute([$type, $itemId]);
    }
    return count($users);
}

function agrea_unread_notifications(PDO $pdo, int $userId): int
{
    agrea_ensure_notify_tables($pdo);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function agrea_is_watching(PDO $pdo, int $userId, string $type, int $itemId): bool
{
    agrea_ensure_notify_tables($pdo);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM watchers WHERE user_id = ? AND item_type = ? AND item_id = ?");
    $stmt->execute([$userId, $type, $itemId]);
    return (int)$stmt->fetchColumn() > 0;
}
