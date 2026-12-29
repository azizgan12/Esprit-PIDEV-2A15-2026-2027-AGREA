<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Equipment.php";

/**
 * Equipment: every member manages their own inventory, and the whole catalogue
 * is browsable by anyone signed in.
 */
class EquipmentController
{
    public const CATEGORIES = [
        "tractor" => "Tractor",
        "irrigation" => "Irrigation",
        "sprayer" => "Sprayer",
        "harvester" => "Harvester",
        "tillage" => "Tillage",
        "tool" => "Hand tool",
        "vehicle" => "Vehicle",
        "other" => "Other",
    ];

    public const CONDITIONS = [
        "new" => "New",
        "good" => "Good",
        "used" => "Used",
        "needs_repair" => "Needs repair",
    ];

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
        $this->uploadDir = __DIR__ . "/../assets/images/equipment/";
        try {
            $this->pdo->exec("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) NULL DEFAULT NULL");
            $this->pdo->exec("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) NULL DEFAULT NULL");
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS equipment_messages (
                    message_id INT NOT NULL AUTO_INCREMENT,
                    equipment_id INT NOT NULL,
                    sender_id INT NOT NULL,
                    recipient_id INT NOT NULL,
                    content TEXT NOT NULL,
                    read_at DATETIME NULL DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (message_id),
                    KEY idx_em_thread (equipment_id, sender_id, recipient_id),
                    KEY idx_em_recipient (recipient_id, read_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $error) {
            error_log("AGREA equipment setup: " . $error->getMessage());
        }
    }

    /** Seller badge: verified account first, then activity. */
    public static function ownerBadge(array $row): string
    {
        if ((int)($row["email_verified"] ?? 0) === 1 && (int)($row["phone_verified"] ?? 0) === 1) {
            return "✅ Verified";
        }
        if ((int)($row["owner_items"] ?? 0) >= 3) {
            return "🏅 Top seller";
        }
        if ((int)($row["owner_items"] ?? 0) >= 1) {
            return "🌿 Active seller";
        }
        return "";
    }

    public static function categoryLabel(string $key): string
    {
        return self::CATEGORIES[$key] ?? "Other";
    }

    public static function conditionLabel(string $key): string
    {
        return self::CONDITIONS[$key] ?? "Used";
    }

    private function requireLogin(): void
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function findOwned($equipmentId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM equipment WHERE equipment_id = ? AND user_id = ?");
        $stmt->execute([$equipmentId, $_SESSION["user_id"]]);
        return $stmt->fetch();
    }

    private function receiveImage(string $field, ?string $currentPath): array
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
            return ["path" => $currentPath, "error" => ""];
        }

        $file = $_FILES[$field];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            return ["path" => $currentPath, "error" => "The image could not be uploaded. Try again."];
        }
        if ($file["size"] > $this->maxUploadBytes) {
            return ["path" => $currentPath, "error" => "The image must be smaller than 4 MB."];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);
        if (!isset($this->allowedMime[$mime])) {
            return ["path" => $currentPath, "error" => "Only JPG, PNG and WEBP images are accepted."];
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            return ["path" => $currentPath, "error" => "The image folder is not writable on the server."];
        }

        $filename = bin2hex(random_bytes(16)) . "." . $this->allowedMime[$mime];
        if (!move_uploaded_file($file["tmp_name"], $this->uploadDir . $filename)) {
            return ["path" => $currentPath, "error" => "The image could not be saved on the server."];
        }

        if ($currentPath && strpos($currentPath, "assets/images/equipment/") === 0) {
            $old = __DIR__ . "/../" . $currentPath;
            if (is_file($old)) {
                @unlink($old);
            }
        }

        return ["path" => "assets/images/equipment/" . $filename, "error" => ""];
    }

    private function deleteImage(?string $path): void
    {
        if (!$path || strpos($path, "assets/images/equipment/") !== 0) {
            return;
        }
        $file = __DIR__ . "/../" . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function equipment()
    {
        $this->requireLogin();

        $category = (string)($_GET["category"] ?? "");
        $search = trim((string)($_GET["q"] ?? ""));
        $condition = (string)($_GET["condition"] ?? "");
        $availableOnly = isset($_GET["available"]) && $_GET["available"] !== "";
        $min = trim((string)($_GET["min"] ?? ""));
        $max = trim((string)($_GET["max"] ?? ""));
        $sort = (string)($_GET["sort"] ?? "newest");

        $sql = "
            SELECT e.*, u.name AS owner_name, u.email_verified, u.phone_verified,
                   (SELECT COUNT(*) FROM equipment e2 WHERE e2.user_id = u.user_id) AS owner_items
            FROM equipment e
            JOIN users u ON u.user_id = e.user_id
            WHERE 1 = 1
        ";
        $params = [];

        if (isset(self::CATEGORIES[$category])) {
            $sql .= " AND e.category = ?";
            $params[] = $category;
        }
        if ($search !== "") {
            $sql .= " AND (e.name LIKE ? OR e.brand LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
            $like = "%" . $search . "%";
            array_push($params, $like, $like, $like, $like);
        }
        if (isset(self::CONDITIONS[$condition])) {
            $sql .= " AND e.condition_status = ?";
            $params[] = $condition;
        }
        if ($availableOnly) {
            $sql .= " AND e.available = 1 AND e.quantity > 0";
        }
        if ($min !== "" && is_numeric($min)) {
            $sql .= " AND e.price >= ?";
            $params[] = (float)$min;
        }
        if ($max !== "" && is_numeric($max)) {
            $sql .= " AND e.price <= ?";
            $params[] = (float)$max;
        }

        switch ($sort) {
            case "price_asc":
                $sql .= " ORDER BY (e.price IS NULL), e.price ASC, e.equipment_id DESC";
                break;
            case "price_desc":
                $sql .= " ORDER BY (e.price IS NULL), e.price DESC, e.equipment_id DESC";
                break;
            case "name":
                $sql .= " ORDER BY e.name ASC";
                break;
            default:
                $sql .= " ORDER BY e.available DESC, e.equipment_id DESC";
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $mine = 0;
        foreach ($items as $item) {
            if ((int)$item["user_id"] === (int)$_SESSION["user_id"]) {
                $mine++;
            }
        }
        $unreadMessages = 0;
        try {
            $unreadStmt = $this->pdo->prepare("SELECT COUNT(*) FROM equipment_messages WHERE recipient_id = ? AND read_at IS NULL");
            $unreadStmt->execute([(int)$_SESSION["user_id"]]);
            $unreadMessages = (int)$unreadStmt->fetchColumn();
        } catch (Throwable $error) {
            $unreadMessages = 0;
        }
        $pager = new Paginator(count($items));
        $items = $pager->slice($items);

        if (isset($_GET["partial"])) {
            require __DIR__ . "/../views/equipment/_results.php";
            return;
        }

        require __DIR__ . "/../views/equipment/index.php";
    }

    public function equipmentSave()
    {
        $this->requireLogin();

        $equipmentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $item = null;
        if ($equipmentId) {
            $item = $this->findOwned($equipmentId);
            if (!$item) {
                http_response_code(404);
                echo "Equipment not found.";
                return;
            }
        }

        $error = "";
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $name = trim($_POST["name"] ?? "");
            $category = (string)($_POST["category"] ?? "other");
            $brand = trim($_POST["brand"] ?? "");
            $condition = (string)($_POST["condition_status"] ?? "used");
            $quantity = filter_var($_POST["quantity"] ?? 1, FILTER_VALIDATE_INT);
            $priceRaw = trim((string)($_POST["price"] ?? ""));
            $location = trim($_POST["location"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $available = isset($_POST["available"]) ? 1 : 0;
            $rawLat = trim((string)($_POST["latitude"] ?? ""));
            $rawLng = trim((string)($_POST["longitude"] ?? ""));
            $latitude = null;
            $longitude = null;
            if ($rawLat !== "" && $rawLng !== "" && is_numeric($rawLat) && is_numeric($rawLng)
                && (float)$rawLat >= -90 && (float)$rawLat <= 90
                && (float)$rawLng >= -180 && (float)$rawLng <= 180) {
                $latitude = (float)$rawLat;
                $longitude = (float)$rawLng;
            }

            $imagePath = $item["image_path"] ?? null;
            $upload = $this->receiveImage("photo", $imagePath);
            $imagePath = $upload["path"];

            if ($upload["error"] !== "") {
                $error = $upload["error"];
            } elseif ($name === "") {
                $error = "Give the equipment a name.";
            } elseif (strlen($name) > 120) {
                $error = "The name must be 120 characters or fewer.";
            } elseif (!isset(self::CATEGORIES[$category])) {
                $error = "Choose a valid category.";
            } elseif (!isset(self::CONDITIONS[$condition])) {
                $error = "Choose a valid condition.";
            } elseif ($quantity === false || $quantity < 1 || $quantity > 9999) {
                $error = "Quantity must be between 1 and 9999.";
            } elseif ($priceRaw !== "" && (!is_numeric($priceRaw) || (float)$priceRaw < 0)) {
                $error = "Price must be a positive number, or left empty.";
            } elseif (strlen($location) > 255) {
                $error = "The location must be 255 characters or fewer.";
            } elseif (strlen($description) > 2000) {
                $error = "Keep the description under 2000 characters.";
            } else {
                $model = new Equipment(
                    $name,
                    $category,
                    $brand,
                    $condition,
                    (int)$quantity,
                    $priceRaw === "" ? null : (float)$priceRaw,
                    $location,
                    $description,
                    $imagePath,
                    $available,
                    $_SESSION["user_id"],
                    $equipmentId
                );

                if ($item) {
                    $this->pdo->prepare("
                        UPDATE equipment
                        SET name = ?, category = ?, brand = ?, condition_status = ?, quantity = ?,
                            price = ?, location = ?, description = ?, image_path = ?, available = ?,
                            latitude = ?, longitude = ?, updated_at = NOW()
                        WHERE equipment_id = ? AND user_id = ?
                    ")->execute([
                        $model->getName(), $model->getCategory(), $model->getBrand(),
                        $model->getConditionStatus(), $model->getQuantity(), $model->getPrice(),
                        $model->getLocation(), $model->getDescription(), $model->getImagePath(),
                        $model->getAvailable(), $latitude, $longitude, $equipmentId, $_SESSION["user_id"],
                    ]);
                } else {
                    $this->pdo->prepare("
                        INSERT INTO equipment
                        (user_id, name, category, brand, condition_status, quantity, price, location, description, image_path, available, latitude, longitude)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $model->getUserId(), $model->getName(), $model->getCategory(),
                        $model->getBrand(), $model->getConditionStatus(), $model->getQuantity(),
                        $model->getPrice(), $model->getLocation(), $model->getDescription(),
                        $model->getImagePath(), $model->getAvailable(), $latitude, $longitude,
                    ]);
                    $equipmentId = (int)$this->pdo->lastInsertId();
                }

                require_once __DIR__ . "/../config/notify.php";
                $wasUnavailable = $item === null || !(int)$item["available"] || (int)$item["quantity"] < 1;
                if ((int)$available === 1 && $wasUnavailable) {
                    agrea_notify_watchers($this->pdo, "equipment", (int)$equipmentId, "Equipment available", $name . " is available now.", "index.php?action=equipmentItem&id=" . (int)$equipmentId);
                }
                header("Location: index.php?action=equipmentItem&id=" . $equipmentId);
                exit;
            }

            $item = array_merge($item ?: [], [
                "name" => $name,
                "category" => $category,
                "brand" => $brand,
                "condition_status" => $condition,
                "quantity" => $quantity,
                "price" => $priceRaw,
                "location" => $location,
                "description" => $description,
                "image_path" => $imagePath,
                "available" => $available,
                "latitude" => $latitude,
                "longitude" => $longitude,
            ]);
        }

        require __DIR__ . "/../views/equipment/form.php";
    }

    /** Inbox: all conversations about my equipment (or ones I started). */
    public function equipmentInbox()
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];

        $threads = [];
        try {
            $stmt = $this->pdo->prepare("
                SELECT m.equipment_id, m.sender_id, m.recipient_id, m.content, m.created_at, m.read_at,
                       e.name AS equipment_name, e.user_id AS owner_id,
                       CASE WHEN m.sender_id = ? THEN m.recipient_id ELSE m.sender_id END AS other_id
                FROM equipment_messages m
                JOIN equipment e ON e.equipment_id = m.equipment_id
                WHERE m.sender_id = ? OR m.recipient_id = ?
                ORDER BY m.created_at DESC
            ");
            $stmt->execute([$userId, $userId, $userId]);
            foreach ($stmt->fetchAll() as $row) {
                $key = (int)$row["equipment_id"] . "-" . (int)$row["other_id"];
                if (!isset($threads[$key])) {
                    $threads[$key] = [
                        "equipment_id" => (int)$row["equipment_id"],
                        "other_id" => (int)$row["other_id"],
                        "equipment_name" => (string)$row["equipment_name"],
                        "last_message" => (string)$row["content"],
                        "last_at" => (string)$row["created_at"],
                        "unread" => 0,
                    ];
                }
                if ((int)$row["recipient_id"] === $userId && $row["read_at"] === null) {
                    $threads[$key]["unread"]++;
                }
            }
            if ($threads) {
                $ids = array_unique(array_map(static fn($t) => (int)$t["other_id"], $threads));
                $in = implode(",", array_fill(0, count($ids), "?"));
                $namesStmt = $this->pdo->prepare("SELECT user_id, name FROM users WHERE user_id IN ($in)");
                $namesStmt->execute(array_values($ids));
                $names = [];
                foreach ($namesStmt->fetchAll() as $row) {
                    $names[(int)$row["user_id"]] = (string)$row["name"];
                }
                foreach ($threads as &$thread) {
                    $thread["other_name"] = $names[$thread["other_id"]] ?? "Member #" . $thread["other_id"];
                }
                unset($thread);
            }
        } catch (Throwable $error) {
            $threads = [];
        }

        $threads = array_values($threads);
        require __DIR__ . "/../views/equipment/inbox.php";
    }

    /** One conversation about one equipment item. */
    public function equipmentMessage()
    {
        $this->requireLogin();
        $userId = (int)$_SESSION["user_id"];
        $equipmentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $with = filter_input(INPUT_GET, "with", FILTER_VALIDATE_INT);

        $item = null;
        if ($equipmentId) {
            $stmt = $this->pdo->prepare("
                SELECT e.*, u.name AS owner_name
                FROM equipment e JOIN users u ON u.user_id = e.user_id
                WHERE e.equipment_id = ?
            ");
            $stmt->execute([$equipmentId]);
            $item = $stmt->fetch();
        }
        if (!$item) {
            http_response_code(404);
            echo "Equipment not found.";
            return;
        }
        $ownerId = (int)$item["user_id"];
        $isOwner = $ownerId === $userId;

        if (!$with) {
            $with = $isOwner ? 0 : $ownerId;
        }
        if (!$isOwner && $with !== $ownerId) {
            $with = $ownerId;
        }
        if ($with === $userId) {
            $with = 0;
        }

        $other = null;
        $messages = [];
        if ($with > 0) {
            $stmt = $this->pdo->prepare("SELECT user_id, name, role FROM users WHERE user_id = ?");
            $stmt->execute([$with]);
            $other = $stmt->fetch();
            if (!$other) {
                $with = 0;
            }
        }
        if ($isOwner && $with === 0) {
            header("Location: index.php?action=equipmentInbox");
            exit;
        }
        if (!$isOwner && !$other) {
            header("Location: index.php?action=equipmentItem&id=" . (int)$equipmentId);
            exit;
        }
        if ($with > 0) {
            $stmt = $this->pdo->prepare("
                SELECT sender_id, recipient_id, content, created_at
                FROM equipment_messages
                WHERE equipment_id = ?
                  AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
                ORDER BY created_at ASC, message_id ASC
            ");
            $stmt->execute([$equipmentId, $userId, $with, $with, $userId]);
            $messages = $stmt->fetchAll();
            $this->pdo->prepare("UPDATE equipment_messages SET read_at = NOW() WHERE equipment_id = ? AND sender_id = ? AND recipient_id = ? AND read_at IS NULL")
                ->execute([$equipmentId, $with, $userId]);
        }

        $threadsCount = 0;
        try {
            $c = $this->pdo->prepare("SELECT COUNT(DISTINCT CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END) FROM equipment_messages WHERE sender_id = ? OR recipient_id = ?");
            $c->execute([$userId, $userId, $userId]);
            $threadsCount = (int)$c->fetchColumn();
        } catch (Throwable $error) {
            $threadsCount = 0;
        }

        require __DIR__ . "/../views/equipment/messages.php";
    }

    /** Send a message to the owner (or to an interested member). */
    public function equipmentMessageSend()
    {
        $this->requireLogin();
        if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
            header("Location: index.php?action=equipmentInbox");
            exit;
        }
        require_once __DIR__ . "/../config/notify.php";

        $userId = (int)$_SESSION["user_id"];
        $equipmentId = filter_input(INPUT_POST, "equipment_id", FILTER_VALIDATE_INT);
        $with = filter_input(INPUT_POST, "with", FILTER_VALIDATE_INT);
        $content = trim((string)($_POST["content"] ?? ""));

        $stmt = $this->pdo->prepare("SELECT equipment_id, user_id, name FROM equipment WHERE equipment_id = ?");
        $stmt->execute([$equipmentId]);
        $item = $stmt->fetch();
        if (!$item) {
            header("Location: index.php?action=equipment");
            exit;
        }
        $ownerId = (int)$item["user_id"];
        if (!$with) {
            $with = $ownerId === $userId ? 0 : $ownerId;
        }
        if ($ownerId !== $userId && $with !== $ownerId) {
            $with = $ownerId;
        }
        if ($with === $userId || !$with) {
            header("Location: index.php?action=equipmentItem&id=" . (int)$equipmentId);
            exit;
        }

        if ($content !== "" && mb_strlen($content) <= 2000) {
            $this->pdo->prepare("
                INSERT INTO equipment_messages (equipment_id, sender_id, recipient_id, content)
                VALUES (?, ?, ?, ?)
            ")->execute([(int)$equipmentId, $userId, (int)$with, $content]);

            try {
                agrea_notify(
                    $this->pdo,
                    (int)$with,
                    "equipment_message",
                    "New message about " . $item["name"],
                    mb_substr($content, 0, 120),
                    "index.php?action=equipmentMessage&id=" . (int)$equipmentId . "&with=" . $userId
                );
            } catch (Throwable $error) {
                error_log("AGREA equipment message notify: " . $error->getMessage());
            }
        }

        header("Location: index.php?action=equipmentMessage&id=" . (int)$equipmentId . "&with=" . (int)$with);
        exit;
    }

    public function equipmentItem()
    {
        $this->requireLogin();

        $equipmentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if (!$equipmentId) {
            header("Location: index.php?action=equipment");
            exit;
        }

        require_once __DIR__ . "/../config/notify.php";
        $watching = agrea_is_watching($this->pdo, (int)$_SESSION["user_id"], "equipment", (int)$equipmentId);
        $notifyFlash = $_SESSION["notify_flash"] ?? null;
        unset($_SESSION["notify_flash"]);

        $stmt = $this->pdo->prepare("
            SELECT e.*, u.name AS owner_name, u.mail AS owner_mail, u.email_verified, u.phone_verified,
                   (SELECT COUNT(*) FROM equipment e2 WHERE e2.user_id = u.user_id) AS owner_items
            FROM equipment e
            JOIN users u ON u.user_id = e.user_id
            WHERE e.equipment_id = ?
        ");
        $stmt->execute([$equipmentId]);
        $item = $stmt->fetch();

        if (!$item) {
            http_response_code(404);
            echo "Equipment not found.";
            return;
        }

        $isOwner = (int)$item["user_id"] === (int)$_SESSION["user_id"]
            || ($_SESSION["role"] ?? "") === "admin";

        $unreadMessages = 0;
        try {
            $unreadStmt = $this->pdo->prepare("SELECT COUNT(*) FROM equipment_messages WHERE recipient_id = ? AND read_at IS NULL");
            $unreadStmt->execute([(int)$_SESSION["user_id"]]);
            $unreadMessages = (int)$unreadStmt->fetchColumn();
        } catch (Throwable $error) {
            $unreadMessages = 0;
        }

        require __DIR__ . "/../views/equipment/show.php";
    }

    public function equipmentDelete()
    {
        $this->requireLogin();

        $equipmentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $item = $equipmentId ? $this->findOwned($equipmentId) : false;

        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$item) {
            header("Location: index.php?action=equipment");
            exit;
        }

        $this->pdo->prepare("DELETE FROM equipment WHERE equipment_id = ? AND user_id = ?")
            ->execute([$item["equipment_id"], $_SESSION["user_id"]]);
        $this->deleteImage($item["image_path"]);

        header("Location: index.php?action=equipment");
        exit;
    }
}
