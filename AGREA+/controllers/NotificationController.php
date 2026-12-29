<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/notify.php";

/**
 * Notification bell API + "notify me when available" watches.
 *
 *   GET  index.php?action=notificationsApi   -> {unread, items[]}
 *   POST index.php?action=notificationsRead  -> mark one (id) or all (all=1) read
 *   POST index.php?action=watchItem          -> toggle a watch (equipment|product)
 */
class NotificationController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = (new Database())->connect();
        agrea_ensure_notify_tables($this->pdo);
    }

    private function requireLogin(): void
    {
        if (isset($_SESSION["user_id"])) {
            return;
        }
        if (($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch") {
            header("Content-Type: application/json; charset=utf-8");
            http_response_code(401);
            echo json_encode(["error" => "login"]);
            exit;
        }
        header("Location: index.php?action=login");
        exit;
    }

    private function json(array $payload): void
    {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode($payload);
        exit;
    }

    public function notificationsApi(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];
        $stmt = $this->pdo->prepare("
            SELECT notification_id, kind, title, body, link, read_at, created_at
            FROM notifications WHERE user_id = ?
            ORDER BY notification_id DESC LIMIT 20
        ");
        $stmt->execute([$userId]);
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[] = [
                "id" => (int)$row["notification_id"],
                "kind" => $row["kind"],
                "title" => $row["title"],
                "body" => $row["body"],
                "link" => $row["link"],
                "read" => $row["read_at"] !== null,
                "at" => $row["created_at"],
            ];
        }
        $this->json([
            "unread" => agrea_unread_notifications($this->pdo, $userId),
            "items" => $items,
        ]);
    }

    public function notificationsRead(): void
    {
        $this->requireLogin();
        if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
            http_response_code(405);
            $this->json(["error" => "method"]);
        }
        $userId = (int)$_SESSION["user_id"];
        if (!empty($_POST["all"])) {
            $this->pdo->prepare("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL")
                ->execute([$userId]);
        } else {
            $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
            if ($id) {
                $this->pdo->prepare("UPDATE notifications SET read_at = NOW() WHERE notification_id = ? AND user_id = ?")
                    ->execute([$id, $userId]);
            }
        }
        $this->json(["unread" => agrea_unread_notifications($this->pdo, $userId)]);
    }

    public function watchItem(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];
        $back = (string)($_POST["back"] ?? "");
        if ($back === "" || strpos($back, "index.php?action=") !== 0) {
            $back = "index.php?action=equipment";
        }

        if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
            $type = (string)($_POST["type"] ?? "");
            $id = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);
            if (in_array($type, ["equipment", "product"], true) && $id) {
                if (agrea_is_watching($this->pdo, $userId, $type, (int)$id)) {
                    $this->pdo->prepare("DELETE FROM watchers WHERE user_id = ? AND item_type = ? AND item_id = ?")
                        ->execute([$userId, $type, (int)$id]);
                    $_SESSION["notify_flash"] = "Removed: you will not be notified about this item.";
                } else {
                    $this->pdo->prepare("INSERT IGNORE INTO watchers (user_id, item_type, item_id) VALUES (?, ?, ?)")
                        ->execute([$userId, $type, (int)$id]);
                    $_SESSION["notify_flash"] = "You will be notified when this item becomes available.";
                }
            }
        }

        header("Location: " . $back);
        exit;
    }
}
