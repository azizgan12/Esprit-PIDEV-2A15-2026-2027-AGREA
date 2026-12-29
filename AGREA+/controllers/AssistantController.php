<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/assistant.php";

/**
 * AGREA Assistant — chat with several conversations, voice, feedback and actions.
 *   GET  index.php?action=chatbot            -> the page
 *   POST index.php?action=chatbotSend        -> JSON {reply, actions, conversation_id, message_id, lang}
 *   POST index.php?action=assistantFeedback  -> JSON {ok, feedback}
 *   GET  index.php?action=chatbotReset&c=ID  -> delete a conversation (no id: start a new chat)
 */
class AssistantController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = (new Database())->connect();
        $this->ensureTables();
    }

    private function ensureTables(): void
    {
        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS assistant_conversations (
                    conversation_id INT NOT NULL AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    title VARCHAR(140) NOT NULL DEFAULT 'New chat',
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (conversation_id),
                    KEY idx_assistant_conv_user (user_id, updated_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS assistant_messages (
                    message_id INT NOT NULL AUTO_INCREMENT,
                    conversation_id INT NOT NULL,
                    role VARCHAR(12) NOT NULL,
                    content TEXT NOT NULL,
                    actions TEXT NULL,
                    feedback TINYINT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (message_id),
                    KEY idx_assistant_msg_conv (conversation_id, message_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $error) {
            error_log("AGREA assistant setup: " . $error->getMessage());
        }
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

    private function conversations(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.conversation_id, c.title, c.created_at, c.updated_at,
                   (SELECT COUNT(*) FROM assistant_messages m WHERE m.conversation_id = c.conversation_id) AS message_count
            FROM assistant_conversations c
            WHERE c.user_id = ?
            ORDER BY c.updated_at DESC, c.conversation_id DESC
            LIMIT 30
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    private function ownedConversation(int $conversationId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM assistant_conversations WHERE conversation_id = ? AND user_id = ?");
        $stmt->execute([$conversationId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function history(int $conversationId): array
    {
        $stmt = $this->pdo->prepare("SELECT role, content FROM assistant_messages WHERE conversation_id = ? ORDER BY message_id DESC LIMIT 12");
        $stmt->execute([$conversationId]);
        $rows = array_reverse($stmt->fetchAll());
        return array_map(static function ($row) {
            return ["role" => $row["role"], "content" => $row["content"]];
        }, $rows);
    }

    public function chatbot(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];
        $conversations = $this->conversations($userId);
        $startNew = isset($_GET["new"]);
        $activeId = (int)($_GET["c"] ?? 0);
        $active = $activeId ? $this->ownedConversation($activeId, $userId) : null;
        if (!$active && !$startNew && $conversations) {
            $active = $this->ownedConversation((int)$conversations[0]["conversation_id"], $userId);
        }
        $messages = [];
        if ($active) {
            $stmt = $this->pdo->prepare("SELECT message_id, role, content, actions, feedback, created_at FROM assistant_messages WHERE conversation_id = ? ORDER BY message_id ASC");
            $stmt->execute([(int)$active["conversation_id"]]);
            $messages = $stmt->fetchAll();
        }
        $aiDriver = agrea_ai_driver();
        require __DIR__ . "/../views/assistant/index.php";
    }

    public function chatbotSend(): void
    {
        $this->requireLogin();
        header("Content-Type: application/json; charset=utf-8");
        if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
            http_response_code(405);
            echo json_encode(["error" => "method"]);
            exit;
        }

        $userId = (int)$_SESSION["user_id"];
        $message = trim((string)($_POST["message"] ?? ""));
        $conversationId = (int)($_POST["conversation_id"] ?? 0);
        if ($message === "") {
            echo json_encode(["error" => "Write a question first."]);
            exit;
        }
        if (mb_strlen($message) > 1000) {
            echo json_encode(["error" => "Keep the question under 1000 characters."]);
            exit;
        }

        $conversation = $conversationId ? $this->ownedConversation($conversationId, $userId) : null;
        if ($conversation) {
            $conversationId = (int)$conversation["conversation_id"];
        } else {
            $title = mb_strimwidth($message, 0, 70, "…");
            $this->pdo->prepare("INSERT INTO assistant_conversations (user_id, title) VALUES (?, ?)")
                ->execute([$userId, $title]);
            $conversationId = (int)$this->pdo->lastInsertId();
        }

        $history = $this->history($conversationId);
        $lang = agrea_assistant_detect_language($message);
        $reply = agrea_assistant_reply($message, $history, $lang);
        $text = (string)($reply["text"] ?? "");
        $actions = $reply["actions"] ?? [];

        $this->pdo->prepare("INSERT INTO assistant_messages (conversation_id, role, content) VALUES (?, 'user', ?)")
            ->execute([$conversationId, $message]);
        $this->pdo->prepare("INSERT INTO assistant_messages (conversation_id, role, content, actions) VALUES (?, 'assistant', ?, ?)")
            ->execute([$conversationId, $text, json_encode($actions, JSON_UNESCAPED_UNICODE)]);
        $messageId = (int)$this->pdo->lastInsertId();
        $this->pdo->prepare("UPDATE assistant_conversations SET updated_at = NOW() WHERE conversation_id = ?")
            ->execute([$conversationId]);

        echo json_encode([
            "reply" => $text,
            "actions" => $actions,
            "conversation_id" => $conversationId,
            "message_id" => $messageId,
            "lang" => $lang,
        ]);
        exit;
    }

    public function assistantFeedback(): void
    {
        $this->requireLogin();
        header("Content-Type: application/json; charset=utf-8");
        if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
            http_response_code(405);
            echo json_encode(["error" => "method"]);
            exit;
        }
        $userId = (int)$_SESSION["user_id"];
        $messageId = (int)($_POST["message_id"] ?? 0);
        $value = (int)($_POST["value"] ?? 0);
        if (!in_array($value, [-1, 0, 1], true)) {
            $value = 0;
        }
        $stmt = $this->pdo->prepare("
            SELECT m.message_id, m.feedback
            FROM assistant_messages m
            JOIN assistant_conversations c ON c.conversation_id = m.conversation_id
            WHERE m.message_id = ? AND c.user_id = ?
        ");
        $stmt->execute([$messageId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(["error" => "Not found"]);
            exit;
        }
        $new = ((int)$row["feedback"] === $value) ? 0 : $value;
        $this->pdo->prepare("UPDATE assistant_messages SET feedback = ? WHERE message_id = ?")
            ->execute([$new ?: null, $messageId]);
        echo json_encode(["ok" => true, "feedback" => $new]);
        exit;
    }

    public function chatbotReset(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];
        $conversationId = (int)($_GET["c"] ?? $_POST["conversation_id"] ?? 0);
        if ($conversationId) {
            if ($this->ownedConversation($conversationId, $userId)) {
                $this->pdo->prepare("DELETE FROM assistant_messages WHERE conversation_id = ?")->execute([$conversationId]);
                $this->pdo->prepare("DELETE FROM assistant_conversations WHERE conversation_id = ?")->execute([$conversationId]);
            }
            header("Location: index.php?action=chatbot");
            exit;
        }
        header("Location: index.php?action=chatbot&new=1");
        exit;
    }
}
