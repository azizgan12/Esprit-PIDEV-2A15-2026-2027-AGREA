<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/ai.php";
require_once __DIR__ . "/../config/billing.php";
require_once __DIR__ . "/../models/PlantScan.php";

/**
 * Plant Doctor: the member uploads a photo of a leaf or plant, AGREA asks the
 * configured AI driver for a diagnosis, and the result is stored with the scan.
 */
class PlantDoctorController
{
    private $pdo;
    private $uploadDir;
    private $maxUploadBytes = 4 * 1024 * 1024;
    private $allowedMime = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
        $this->uploadDir = __DIR__ . "/../assets/images/plants/";
    }

    private function requireLogin(): void
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    /**
     * The Plant Doctor is a paid feature: a few free analyses for a new account,
     * then a subscription. Reading old conversations and editing them stays free.
     */
    private function entitlement(): array
    {
        $stmt = $this->pdo->prepare("SELECT plant_subscription_until, plant_trial_scans FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION["user_id"]]);
        $row = $stmt->fetch() ?: [];

        $until = $row["plant_subscription_until"] ?? null;
        $subscribed = $until !== null && $until !== "" && strtotime((string)$until) > time();
        $used = (int)($row["plant_trial_scans"] ?? 0);
        $limit = agrea_trial_limit();
        $left = max(0, $limit - $used);

        return [
            "subscribed" => $subscribed,
            "until" => $until,
            "trial_used" => $used,
            "trial_left" => $left,
            "trial_limit" => $limit,
            "can_analyze" => $subscribed || $left > 0,
        ];
    }

    private function requireAnalysisAccess(): array
    {
        $entitlement = $this->entitlement();
        if (!$entitlement["can_analyze"]) {
            $_SESSION["pay_flash"] = [
                "type" => "error",
                "text" => "Your free analyses are used up. Choose a plan to keep using the plant doctor.",
            ];
            header("Location: index.php?action=plantPaywall");
            exit;
        }
        return $entitlement;
    }

    private function consumeTrial(): void
    {
        $this->pdo->prepare("UPDATE users SET plant_trial_scans = plant_trial_scans + 1 WHERE user_id = ?")
            ->execute([$_SESSION["user_id"]]);
    }

    private function findOwnedScan($scanId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM plant_scans WHERE scan_id = ? AND user_id = ?");
        $stmt->execute([$scanId, $_SESSION["user_id"]]);
        return $stmt->fetch();
    }

    // Validates one uploaded photo, stores it under a random name.
    // Returns ["path" => string|null, "error" => string].
    private function receiveImage(string $field, ?string $currentPath): array
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
            return ["path" => $currentPath, "error" => ""];
        }

        $file = $_FILES[$field];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            return ["path" => $currentPath, "error" => "The photo could not be uploaded. Try again with a smaller file."];
        }
        if ($file["size"] > $this->maxUploadBytes) {
            return ["path" => $currentPath, "error" => "The photo must be smaller than 4 MB."];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);
        if (!isset($this->allowedMime[$mime])) {
            return ["path" => $currentPath, "error" => "Only JPG, PNG and WEBP photos are accepted."];
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            return ["path" => $currentPath, "error" => "The photo folder is not writable on the server."];
        }

        $filename = bin2hex(random_bytes(16)) . "." . $this->allowedMime[$mime];
        if (!move_uploaded_file($file["tmp_name"], $this->uploadDir . $filename)) {
            return ["path" => $currentPath, "error" => "The photo could not be saved on the server."];
        }

        if ($currentPath && strpos($currentPath, "assets/images/plants/") === 0) {
            $old = __DIR__ . "/../" . $currentPath;
            if (is_file($old)) {
                @unlink($old);
            }
        }

        return ["path" => "assets/images/plants/" . $filename, "error" => ""];
    }

    private function deleteImage(?string $path): void
    {
        if (!$path || strpos($path, "assets/images/plants/") !== 0) {
            return;
        }
        $file = __DIR__ . "/../" . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function storeMessage(int $scanId, string $role, string $content): void
    {
        $this->pdo->prepare("INSERT INTO plant_messages (scan_id, role, content) VALUES (?, ?, ?)")
            ->execute([$scanId, $role, $content]);
    }

    private function messagesOf(int $scanId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT role, content, created_at FROM plant_messages
            WHERE scan_id = ? ORDER BY message_id
        ");
        $stmt->execute([$scanId]);
        return $stmt->fetchAll();
    }

    // Turns the structured diagnosis into the assistant's first chat bubble.
    private function diagnosisText(array $result): string
    {
        $steps = static function (?string $text): array {
            $parts = array_map("trim", explode(";", (string)$text));
            return array_values(array_filter($parts, static fn($part) => $part !== ""));
        };

        $text = "**" . $result["disease"] . "** — " . (int)$result["confidence"]
            . "% confidence, " . $result["severity"] . " severity.\n\n" . $result["summary"];

        $treatment = $steps($result["treatment"]);
        if ($treatment) {
            $text .= "\n\nWhat to do now:\n• " . implode("\n• ", $treatment);
        }

        $prevention = $steps($result["prevention"]);
        if ($prevention) {
            $text .= "\n\nKeep it from coming back:\n• " . implode("\n• ", $prevention);
        }
return $text;
    }

    // Calls the configured driver and stores the answer on the scan row.
    // Returns true when a diagnosis was produced (that is what costs a credit).
    private function analyze(int $scanId, string $imagePath, string $crop, string $notes): bool
    {
        $absolute = __DIR__ . "/../" . $imagePath;

        try {
            if (!is_file($absolute)) {
                throw new AgreaAiException("The stored photo is missing on the server. Upload it again.");
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($absolute);
            $result = agrea_ai_analyze($absolute, $mime, $crop, $notes);

            $this->pdo->prepare("
                UPDATE plant_scans
                SET status = 'done', provider = ?, disease = ?, confidence = ?, severity = ?,
                    summary = ?, treatment = ?, prevention = ?, error_message = NULL,
                    analyzed_at = NOW()
                WHERE scan_id = ?
            ")->execute([
                $result["provider"],
                $result["disease"],
                $result["confidence"],
                $result["severity"],
                $result["summary"],
                $result["treatment"],
                $result["prevention"],
                $scanId,
            ]);

            $this->storeMessage($scanId, "assistant", $this->diagnosisText($result));
            $this->createReminders($scanId, $result);

            return true;
        } catch (Throwable $exception) {
            error_log("AGREA Plant Doctor analysis failed: " . $exception->getMessage());
            $this->pdo->prepare("UPDATE plant_scans SET status = 'error', error_message = ? WHERE scan_id = ?")
                ->execute([substr($exception->getMessage(), 0, 250), $scanId]);
            $this->storeMessage($scanId, "assistant", "I could not read that photo: " . $exception->getMessage());

            return false;
        }
    }

    // ---------------------------------------------------------------- reminders

    // Three dated follow-ups per diagnosis, scaled to the severity.
    private function createReminders(int $scanId, array $result): void
    {
        $severity = (string)($result["severity"] ?? "medium");

        if ($severity === "high") {
            $plan = [
                [1, "Recheck the plant", "Look at the affected leaves again and remove any new spots."],
                [5, "Second treatment", "Apply the second treatment if the problem is still spreading."],
                [14, "Prevention check", "Inspect the new growth and the area around the plant."],
            ];
        } elseif ($severity === "medium") {
            $plan = [
                [3, "Check the progress", "Compare the leaves with the photo you uploaded."],
                [10, "Second treatment", "Repeat the treatment if the spots are still spreading."],
                [21, "Season check", "Look for the first signs on the new leaves."],
            ];
        } else {
            $plan = [
                [5, "Check the leaves", "Look under the leaves for pests or new spots."],
                [14, "Follow-up", "Water at the base and check the new growth."],
                [30, "Season review", "Review the plant and note what worked."],
            ];
        }

        $this->pdo->prepare("DELETE FROM plant_reminders WHERE scan_id = ?")->execute([$scanId]);
        $insert = $this->pdo->prepare("
            INSERT INTO plant_reminders (scan_id, user_id, due_at, title, body)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), ?, ?)
        ");
        foreach ($plan as $step) {
            $insert->execute([$scanId, $_SESSION["user_id"], $step[0], $step[1], $step[2]]);
        }
    }

    private function remindersOf(int $scanId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM plant_reminders WHERE scan_id = ? ORDER BY due_at");
        $stmt->execute([$scanId]);
        return $stmt->fetchAll();
    }

    public function plantReminderDone()
    {
        $this->requireLogin();
        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scanId = (int)(filter_input(INPUT_GET, "scan", FILTER_VALIDATE_INT) ?: 0);
        $back = (string)($_GET["back"] ?? "doctor");
        if ($_SERVER["REQUEST_METHOD"] === "POST" && $id) {
            $stmt = $this->pdo->prepare("SELECT reminder_id, scan_id, sent_at FROM plant_reminders WHERE reminder_id = ? AND user_id = ?");
            $stmt->execute([$id, $_SESSION["user_id"]]);
            $row = $stmt->fetch();
            if ($row) {
                $scanId = (int)$row["scan_id"];
                if (!empty($row["sent_at"])) {
                    $this->pdo->prepare("UPDATE plant_reminders SET sent_at = NULL WHERE reminder_id = ? AND user_id = ?")
                        ->execute([$id, $_SESSION["user_id"]]);
                } else {
                    $this->pdo->prepare("UPDATE plant_reminders SET sent_at = NOW() WHERE reminder_id = ? AND user_id = ?")
                        ->execute([$id, $_SESSION["user_id"]]);
                }
            }
        }
        if ($back === "home") {
            header("Location: index.php?action=home");
            exit;
        }
        header("Location: index.php?action=plantDoctor" . ($scanId ? "&id=" . $scanId : ""));
        exit;
    }

    // A reminder the farmer dates themselves (date + optional title and note).
    public function plantReminderAdd()
    {
        $this->requireLogin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: index.php?action=plantDoctor");
            exit;
        }
        $scanId = (int)($_POST["scan_id"] ?? 0);
        $scan = $scanId ? $this->findOwnedScan($scanId) : false;
        if (!$scan) {
            http_response_code(404);
            echo "Scan not found.";
            return;
        }
        $dueDate = trim((string)($_POST["due_date"] ?? ""));
        $due = DateTime::createFromFormat("Y-m-d", $dueDate);
        $today = new DateTime("today");
        $limit = (new DateTime("today"))->modify("+2 years");
        if (!$due || $due->format("Y-m-d") !== $dueDate || $due < $today || $due > $limit) {
            $_SESSION["pd_flash"] = ["type" => "error", "text" => "Choose a valid date between today and two years from now."];
            header("Location: index.php?action=plantDoctor&id=" . $scanId);
            exit;
        }
        $title = trim((string)($_POST["title"] ?? ""));
        $body = trim((string)($_POST["body"] ?? ""));
        if ($title === "") {
            $title = "Field reminder";
        }
        if ($body === "") {
            $body = "Check on the " . ((string)($scan["crop"] ?? "") !== "" ? (string)$scan["crop"] : "plant") . " and note what changed.";
        }
        $this->pdo->prepare("
            INSERT INTO plant_reminders (scan_id, user_id, due_at, title, body)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$scanId, $_SESSION["user_id"], $due->format("Y-m-d") . " 09:00:00", mb_substr($title, 0, 120), mb_substr($body, 0, 240)]);
        $_SESSION["pd_flash"] = ["type" => "success", "text" => "Reminder saved for " . $due->format("d M Y") . "."];
        header("Location: index.php?action=plantDoctor&id=" . $scanId);
        exit;
    }

    // Products from the farm shop that fit the crop or the problem in this scan.
    private function shopSuggestions(array $scan): array
    {
        $ignore = ["the", "and", "with", "from", "plant", "plants", "healthy", "fungal", "bacterial", "viral", "pest", "deficiency", "infestation", "spot", "spots", "leaf", "leaves", "any", "late", "early", "root", "rot", "fruit", "fruits"];
        $keywords = [];
        $crop = (string)($scan["crop"] ?? "");
        foreach (preg_split("/[,;\/]+/", $crop) ?: [] as $part) {
            $part = mb_strtolower(trim($part));
            if (mb_strlen($part) >= 3 && !in_array($part, $ignore, true)) {
                $keywords[] = $part;
            }
        }
        $disease = (string)($scan["disease"] ?? "");
        foreach (preg_split("/[^a-z]+/i", mb_strtolower($disease)) ?: [] as $word) {
            $word = trim($word);
            if (strlen($word) >= 4 && !in_array($word, $ignore, true)) {
                $keywords[] = $word;
            }
        }
        $keywords = array_values(array_unique($keywords));
        try {
            if ($keywords) {
                $clauses = [];
                $params = [];
                foreach (array_slice($keywords, 0, 6) as $keyword) {
                    $clauses[] = "(LOWER(name) LIKE ? OR LOWER(description) LIKE ? OR LOWER(category) LIKE ?)";
                    $like = "%" . $keyword . "%";
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                }
                $stmt = $this->pdo->prepare("
                    SELECT product_id, seller_id, name, category, description, price, unit, stock, image_path
                    FROM commerce_products
                    WHERE is_active = 1 AND stock > 0 AND (" . implode(" OR ", $clauses) . ")
                    ORDER BY product_id DESC
                    LIMIT 4
                ");
                $stmt->execute($params);
                $rows = $stmt->fetchAll();
                if ($rows) {
                    return $rows;
                }
            }
            $stmt = $this->pdo->query("
                SELECT product_id, seller_id, name, category, description, price, unit, stock, image_path
                FROM commerce_products
                WHERE is_active = 1 AND stock > 0
                ORDER BY product_id DESC
                LIMIT 3
            ");
            return $stmt->fetchAll();
        } catch (Throwable $error) {
            error_log("AGREA shop suggestions: " . $error->getMessage());
            return [];
        }
    }

    public function plantLibrary()
    {
        $this->requireLogin();
        $library = agrea_plant_library();
        $types = [];
        foreach ($library as $entry) {
            $types[$entry["type"]] = true;
        }
        $types = array_keys($types);
        sort($types);
        require __DIR__ . "/../views/plantdoctor/library.php";
    }

    public function plantScanPrint()
    {
        $this->requireLogin();
        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = $scanId ? $this->findOwnedScan($scanId) : false;
        if (!$scan) {
            http_response_code(404);
            echo "Scan not found.";
            return;
        }
        $messages = $this->messagesOf((int)$scan["scan_id"]);
        $reminders = $this->remindersOf((int)$scan["scan_id"]);
        require __DIR__ . "/../views/plantdoctor/print.php";
    }

    public function plantDoctor()
    {
        $this->requireLogin();

        $stmt = $this->pdo->prepare("SELECT * FROM plant_scans WHERE user_id = ? ORDER BY scan_id DESC LIMIT 60");
        $stmt->execute([$_SESSION["user_id"]]);
        $scans = $stmt->fetchAll();

        $activeId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $startFresh = isset($_GET["new"]);
        $active = null;
        foreach ($scans as $row) {
            if ($activeId && (int)$row["scan_id"] === (int)$activeId) {
                $active = $row;
                break;
            }
        }
        if (!$active && $scans && !$activeId && !$startFresh) {
            $active = $scans[0];
        }

        $messages = $active ? $this->messagesOf((int)$active["scan_id"]) : [];
        $reminders = $active ? $this->remindersOf((int)$active["scan_id"]) : [];
        $shopSuggestions = $active ? $this->shopSuggestions($active) : [];

        $dueStmt = $this->pdo->prepare("
            SELECT r.*, s.crop, s.disease
            FROM plant_reminders r
            JOIN plant_scans s ON s.scan_id = r.scan_id
            WHERE r.user_id = ? AND r.sent_at IS NULL AND r.due_at <= NOW()
            ORDER BY r.due_at
            LIMIT 5
        ");
        $dueStmt->execute([$_SESSION["user_id"]]);
        $dueReminders = $dueStmt->fetchAll();

        $flash = $_SESSION["pd_flash"] ?? null;
        unset($_SESSION["pd_flash"]);

        $aiDriver = agrea_ai_driver();
        $entitlement = $this->entitlement();
        $stats = ["total" => count($scans), "issues" => 0, "healthy" => 0];
        foreach ($scans as $scan) {
            if ($scan["status"] !== "done") {
                continue;
            }
            if (stripos((string)$scan["disease"], "healthy") !== false) {
                $stats["healthy"]++;
            } else {
                $stats["issues"]++;
            }
        }

        require __DIR__ . "/../views/plantdoctor/index.php";
    }

    /**
     * One chat turn: an optional photo (starts a new diagnosis) and/or a message.
     * A photo always opens a new conversation; text alone continues the thread.
     */
    public function plantChatSend()
    {
        $this->requireLogin();

        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = $scanId ? $this->findOwnedScan($scanId) : null;

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        $message = trim((string)($_POST["message"] ?? ""));
        $message = function_exists("mb_substr") ? mb_substr($message, 0, 1000) : substr($message, 0, 1000);
        $hasPhoto = isset($_FILES["photo"]) && $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE;
        $thread = $scan ? "&id=" . (int)$scan["scan_id"] : "";

        if (!$scan && !$hasPhoto) {
            $_SESSION["pd_flash"] = ["type" => "error", "text" => "Attach a photo of the plant to start a diagnosis."];
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        if ($hasPhoto) {
            $entitlement = $this->requireAnalysisAccess();

            $upload = $this->receiveImage("photo", null);
            if ($upload["error"] !== "") {
                $_SESSION["pd_flash"] = ["type" => "error", "text" => $upload["error"]];
                header("Location: index.php?action=plantDoctor" . $thread);
                exit;
            }

            $crop = $scan ? (string)$scan["crop"] : "";
            $this->pdo->prepare("
                INSERT INTO plant_scans (user_id, image_path, crop, notes, status) VALUES (?, ?, ?, ?, 'pending')
            ")->execute([$_SESSION["user_id"], $upload["path"], $crop, $message]);
            $newId = (int)$this->pdo->lastInsertId();

            $this->storeMessage($newId, "user", $message !== "" ? $message : "Please analyse this photo.");
            $analysed = $this->analyze($newId, $upload["path"], $crop, $message);

            if ($analysed && !$entitlement["subscribed"]) {
                $this->consumeTrial();
            }

            header("Location: index.php?action=plantDoctor&id=" . $newId);
            exit;
        }

        if ($message === "") {
            header("Location: index.php?action=plantDoctor" . $thread);
            exit;
        }

        // Follow-ups also call the AI: they need access, but they never consume
        // one of the free analyses (only a new photo does).
        $this->requireAnalysisAccess();

        $this->storeMessage((int)$scan["scan_id"], "user", $message);

        $absolute = __DIR__ . "/../" . $scan["image_path"];
        $hasImage = is_file($absolute);

        try {
            $mime = "image/jpeg";
            if ($hasImage) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($absolute) ?: "image/jpeg";
            }
            $reply = agrea_ai_chat(
                $this->messagesOf((int)$scan["scan_id"]),
                $hasImage ? $absolute : null,
                $mime,
                (string)$scan["crop"],
                (string)$scan["disease"]
            );
        } catch (Throwable $exception) {
            error_log("AGREA Plant Doctor chat failed: " . $exception->getMessage());
            $reply = "I could not answer that right now. " . $exception->getMessage();
        }

        $this->storeMessage((int)$scan["scan_id"], "assistant", $reply);

        header("Location: index.php?action=plantDoctor" . $thread);
        exit;
    }

    public function plantScanSave()
    {
        $this->requireLogin();

        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = null;
        if ($scanId) {
            $scan = $this->findOwnedScan($scanId);
            if (!$scan) {
                http_response_code(404);
                echo "Scan not found.";
                return;
            }
        }

        $error = "";
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            // Saving always re-runs the analysis, so it needs access too.
            $entitlement = $this->requireAnalysisAccess();

            $crop = trim($_POST["crop"] ?? "");
            $notes = trim($_POST["notes"] ?? "");
            $imagePath = $scan["image_path"] ?? null;

            $upload = $this->receiveImage("photo", $imagePath);
            $imagePath = $upload["path"];

            if ($upload["error"] !== "") {
                $error = $upload["error"];
            } elseif (!$imagePath) {
                $error = "Choose a photo of the plant first.";
            } elseif (strlen($crop) > 100) {
                $error = "The crop name must be 100 characters or fewer.";
            } elseif (strlen($notes) > 1000) {
                $error = "Keep the notes under 1000 characters.";
            } else {
                $model = new PlantScan($imagePath, $crop, $notes, $_SESSION["user_id"], $scanId);

                if ($scan) {
                    $this->pdo->prepare("
                        UPDATE plant_scans SET crop = ?, notes = ?, image_path = ? WHERE scan_id = ? AND user_id = ?
                    ")->execute([$model->getCrop(), $model->getNotes(), $imagePath, $scanId, $_SESSION["user_id"]]);
                    $scanId = (int)$scanId;
                } else {
                    $this->pdo->prepare("
                        INSERT INTO plant_scans (user_id, image_path, crop, notes, status) VALUES (?, ?, ?, ?, 'pending')
                    ")->execute([$model->getUserId(), $model->getImagePath(), $model->getCrop(), $model->getNotes()]);
                    $scanId = (int)$this->pdo->lastInsertId();
                }

                // Analyse right away so the visitor lands on a finished result.
                $analysed = $this->analyze($scanId, $imagePath, $crop, $notes);

                if ($analysed && !$entitlement["subscribed"]) {
                    $this->consumeTrial();
                }

                $_SESSION["pd_flash"] = $analysed
                    ? ["type" => "success", "text" => "Saved and analysed at " . date("H:i") . "."]
                    : ["type" => "error", "text" => "Saved, but the analysis could not run. Try again in a moment."];

                header("Location: index.php?action=plantScan&id=" . $scanId);
                exit;
            }

            $scan = array_merge($scan ?: [], [
                "image_path" => $imagePath,
                "crop" => $crop,
                "notes" => $notes,
            ]);
        }

        $aiDriver = agrea_ai_driver();
        require __DIR__ . "/../views/plantdoctor/form.php";
    }

    public function plantScan()
    {
        $this->requireLogin();

        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = $scanId ? $this->findOwnedScan($scanId) : false;
        if (!$scan) {
            http_response_code(404);
            echo "Scan not found.";
            return;
        }

        $aiDriver = agrea_ai_driver();
        $flash = $_SESSION["pd_flash"] ?? null;
        unset($_SESSION["pd_flash"]);
        $reminders = $this->remindersOf((int)$scan["scan_id"]);
        $shopSuggestions = $this->shopSuggestions($scan);
        require __DIR__ . "/../views/plantdoctor/show.php";
    }

    public function plantScanAnalyze()
    {
        $this->requireLogin();

        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = $scanId ? $this->findOwnedScan($scanId) : false;

        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$scan) {
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        $entitlement = $this->requireAnalysisAccess();

        $analysed = $this->analyze((int)$scan["scan_id"], (string)$scan["image_path"], (string)$scan["crop"], (string)$scan["notes"]);

        if ($analysed && !$entitlement["subscribed"]) {
            $this->consumeTrial();
        }

        $_SESSION["pd_flash"] = $analysed
            ? ["type" => "success", "text" => "Analysis refreshed at " . date("H:i") . "."]
            : ["type" => "error", "text" => "The analysis could not run. Try again in a moment."];

        header("Location: index.php?action=plantScan&id=" . (int)$scan["scan_id"]);
        exit;
    }

    public function plantScanDelete()
    {
        $this->requireLogin();

        $scanId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $scan = $scanId ? $this->findOwnedScan($scanId) : false;

        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$scan) {
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        $this->pdo->prepare("DELETE FROM plant_scans WHERE scan_id = ? AND user_id = ?")
            ->execute([$scan["scan_id"], $_SESSION["user_id"]]);
        $this->deleteImage($scan["image_path"]);

        header("Location: index.php?action=plantDoctor");
        exit;
    }

    // ---------------------------------------------------------------- billing

    public function plantPaywall()
    {
        $this->requireLogin();

        $entitlement = $this->entitlement();
        $plans = agrea_plans();
        $flash = $_SESSION["pay_flash"] ?? null;
        unset($_SESSION["pay_flash"]);

        require __DIR__ . "/../views/plantdoctor/paywall.php";
    }

    public function plantCheckout()
    {
        $this->requireLogin();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: index.php?action=plantPaywall");
            exit;
        }

        $planKey = (string)($_POST["plan"] ?? "");
        $plan = agrea_plan($planKey);
        if (!$plan) {
            $_SESSION["pay_flash"] = ["type" => "error", "text" => "Choose a plan first."];
            header("Location: index.php?action=plantPaywall");
            exit;
        }

        if ($this->entitlement()["subscribed"]) {
            $_SESSION["pay_flash"] = ["type" => "success", "text" => "Your subscription is already active."];
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        $reference = "AGREA-" . strtoupper(bin2hex(random_bytes(5)));
        $this->pdo->prepare("
            INSERT INTO payments (user_id, reference, plan, amount, currency, status, provider)
            VALUES (?, ?, ?, ?, ?, 'pending', ?)
        ")->execute([
            $_SESSION["user_id"],
            $reference,
            $planKey,
            $plan["price"],
            AGREA_CURRENCY,
            agrea_payment_driver(),
        ]);

        header("Location: index.php?action=plantPay&id=" . (int)$this->pdo->lastInsertId());
        exit;
    }

    private function findPayment($paymentId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM payments WHERE payment_id = ? AND user_id = ?");
        $stmt->execute([$paymentId, $_SESSION["user_id"]]);
        return $stmt->fetch();
    }

    public function plantPay()
    {
        $this->requireLogin();

        $paymentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $payment = $paymentId ? $this->findPayment($paymentId) : false;
        if (!$payment) {
            header("Location: index.php?action=plantPaywall");
            exit;
        }

        if ($payment["status"] === "paid") {
            header("Location: index.php?action=plantDoctor");
            exit;
        }

        $plan = agrea_plan((string)$payment["plan"]);
        $error = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $decision = (string)($_POST["decision"] ?? "pay");
            $paymentId = (int)$payment["payment_id"];

            if ($decision === "cancel") {
                $this->pdo->prepare("
                    UPDATE payments SET status = 'cancelled'
                    WHERE payment_id = ? AND user_id = ? AND status = 'pending'
                ")->execute([$paymentId, $_SESSION["user_id"]]);

                $_SESSION["pay_flash"] = ["type" => "error", "text" => "Payment cancelled. No plan was activated."];
                header("Location: index.php?action=plantPaywall");
                exit;
            }

            $days = (int)($plan["days"] ?? 0);
            if ($days < 1) {
                $error = "This plan cannot be activated. Start again from the plans page.";
            } else {
                $this->pdo->beginTransaction();
                try {
                    $mark = $this->pdo->prepare("
                        UPDATE payments
                        SET status = 'paid', paid_at = NOW(), provider_ref = ?
                        WHERE payment_id = ? AND user_id = ? AND status = 'pending'
                    ");
                    $mark->execute(["demo-" . bin2hex(random_bytes(4)), $paymentId, $_SESSION["user_id"]]);

                    if ($mark->rowCount() === 1) {
                        // Extend from the current end date when it is still ahead.
                        $this->pdo->prepare("
                            UPDATE users
                            SET plant_subscription_until = DATE_ADD(
                                GREATEST(COALESCE(plant_subscription_until, NOW()), NOW()),
                                INTERVAL {$days} DAY
                            )
                            WHERE user_id = ?
                        ")->execute([$_SESSION["user_id"]]);
                    }

                    $this->pdo->commit();
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $entitlement = $this->entitlement();
                $until = $entitlement["until"] !== null && $entitlement["until"] !== ""
                    ? date("d M Y", strtotime((string)$entitlement["until"]))
                    : "";

                $_SESSION["pd_flash"] = [
                    "type" => "success",
                    "text" => "Subscription active" . ($until !== "" ? " until " . $until : "") . ". Unlimited analyses unlocked.",
                ];

                header("Location: index.php?action=plantDoctor");
                exit;
            }
        }

        require __DIR__ . "/../views/plantdoctor/pay.php";
    }
}
