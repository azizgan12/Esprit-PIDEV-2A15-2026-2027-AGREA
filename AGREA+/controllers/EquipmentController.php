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
            SELECT e.*, u.name AS owner_name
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
                            updated_at = NOW()
                        WHERE equipment_id = ? AND user_id = ?
                    ")->execute([
                        $model->getName(), $model->getCategory(), $model->getBrand(),
                        $model->getConditionStatus(), $model->getQuantity(), $model->getPrice(),
                        $model->getLocation(), $model->getDescription(), $model->getImagePath(),
                        $model->getAvailable(), $equipmentId, $_SESSION["user_id"],
                    ]);
                } else {
                    $this->pdo->prepare("
                        INSERT INTO equipment
                        (user_id, name, category, brand, condition_status, quantity, price, location, description, image_path, available)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $model->getUserId(), $model->getName(), $model->getCategory(),
                        $model->getBrand(), $model->getConditionStatus(), $model->getQuantity(),
                        $model->getPrice(), $model->getLocation(), $model->getDescription(),
                        $model->getImagePath(), $model->getAvailable(),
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
            ]);
        }

        require __DIR__ . "/../views/equipment/form.php";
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
            SELECT e.*, u.name AS owner_name, u.mail AS owner_mail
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
