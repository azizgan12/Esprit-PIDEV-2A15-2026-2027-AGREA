<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/assistant.php";

/**
 * AGREA Assistant — a small chatbot page with voice input/output.
 *   GET  index.php?action=chatbot      -> the page
 *   POST index.php?action=chatbotSend  -> JSON {reply}
 *   GET  index.php?action=chatbotReset -> clear the conversation
 */
class AssistantController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = (new Database())->connect();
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

    private function history(): array
    {
        $history = $_SESSION["assistant_history"] ?? [];
        return is_array($history) ? $history : [];
    }

    public function chatbot(): void
    {
        $this->requireLogin();
        $history = $this->history();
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

        $message = trim((string)($_POST["message"] ?? ""));
        if ($message === "") {
            echo json_encode(["error" => "Write a question first."]);
            exit;
        }
        if (mb_strlen($message) > 1000) {
            echo json_encode(["error" => "Keep the question under 1000 characters."]);
            exit;
        }

        $history = $this->history();
        $reply = agrea_assistant_reply($message, $history);

        $history[] = ["role" => "user", "content" => $message];
        $history[] = ["role" => "assistant", "content" => $reply];
        if (count($history) > 12) {
            $history = array_slice($history, -12);
        }
        $_SESSION["assistant_history"] = $history;

        echo json_encode(["reply" => $reply]);
        exit;
    }

    public function chatbotReset(): void
    {
        $this->requireLogin();
        unset($_SESSION["assistant_history"]);
        header("Location: index.php?action=chatbot");
        exit;
    }
}
