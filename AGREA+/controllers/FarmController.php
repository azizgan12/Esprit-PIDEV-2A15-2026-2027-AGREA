<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Farm.php";

class FarmController
{
    private $pdo;
    private $uploadDir;
    private $allowedMime = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
        $this->uploadDir = __DIR__ . "/../assets/images/farms/";
        if ($this->tableExists("farms")) {
            $this->ensureColumn("farms", "latitude", "DECIMAL(10,7) NULL DEFAULT NULL");
            $this->ensureColumn("farms", "longitude", "DECIMAL(10,7) NULL DEFAULT NULL");
            $this->ensureColumn("farms", "image_path", "VARCHAR(255) NULL DEFAULT NULL");
        }
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }

    private function ensureColumn(string $table, string $column, string $definition): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM `$table` LIKE " . $this->pdo->quote($column));
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    private function requireLogin()
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function requireFarmAccess()
    {
        $this->requireLogin();
        if (!in_array($_SESSION["role"] ?? "", ["farmer", "admin"], true)) {
            header("Location: index.php?action=home");
            exit;
        }
    }

    private function checkAdmin()
    {
        if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function treesTableExists()
    {
        return (bool)$this->pdo->query("SHOW TABLES LIKE 'trees'")->fetchColumn();
    }

    private function getOwnedFarm($farmId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM farms WHERE farm_id = ? AND user_id = ?");
        $stmt->execute([$farmId, $_SESSION["user_id"]]);
        return $stmt->fetch();
    }

    private function receiveImage(?string $currentPath): array
    {
        if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] === UPLOAD_ERR_NO_FILE) {
            return ["path" => $currentPath, "error" => ""];
        }
        $file = $_FILES["photo"];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            return ["path" => $currentPath, "error" => "The photo could not be uploaded. Try again."];
        }
        if ($file["size"] > 4 * 1024 * 1024) {
            return ["path" => $currentPath, "error" => "The photo must be smaller than 4 MB."];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if (!isset($this->allowedMime[$mime]) || !is_uploaded_file($file["tmp_name"])) {
            return ["path" => $currentPath, "error" => "Only JPG, PNG and WEBP photos are accepted."];
        }
        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            return ["path" => $currentPath, "error" => "The photo folder is not writable on the server."];
        }
        $filename = bin2hex(random_bytes(16)) . "." . $this->allowedMime[$mime];
        if (!move_uploaded_file($file["tmp_name"], $this->uploadDir . $filename)) {
            return ["path" => $currentPath, "error" => "The photo could not be saved on the server."];
        }
        if ($currentPath && strpos($currentPath, "assets/images/farms/") === 0) {
            $old = __DIR__ . "/../" . $currentPath;
            if (is_file($old)) @unlink($old);
        }
        return ["path" => "assets/images/farms/" . $filename, "error" => ""];
    }

    private function deleteImage(?string $path): void
    {
        if ($path && strpos($path, "assets/images/farms/") === 0) {
            $file = __DIR__ . "/../" . $path;
            if (is_file($file)) @unlink($file);
        }
    }

    public function farms()
    {
        $this->requireFarmAccess();
        $stmt = $this->pdo->prepare("SELECT * FROM farms WHERE user_id = ? ORDER BY farm_id DESC");
        $stmt->execute([$_SESSION["user_id"]]);
        $farms = $stmt->fetchAll();
        $pager = new Paginator(count($farms));
        $farms = $pager->slice($farms);
        $treesTableAvailable = $this->treesTableExists();
        if ($treesTableAvailable && $farms) {
            $counts = $this->pdo->prepare("SELECT farm_id, COUNT(DISTINCT tree_type) AS tree_type_count FROM trees WHERE farm_id IN (" . implode(",", array_fill(0, count($farms), "?")) . ") GROUP BY farm_id");
            $counts->execute(array_column($farms, "farm_id"));
            $countByFarm = array_column($counts->fetchAll(), "tree_type_count", "farm_id");
            foreach ($farms as &$farm) {
                $farm["tree_type_count"] = (int)($countByFarm[$farm["farm_id"]] ?? 0);
            }
            unset($farm);
        }
        require __DIR__ . "/../views/farms/index.php";
    }

    /** Map point from the form: [lat, lng], [null, null] when empty, false when invalid. */
    private function postedCoordinates()
    {
        $lat = $_POST["latitude"] ?? "";
        $lng = $_POST["longitude"] ?? "";
        if (!is_string($lat) || !is_string($lng)) return false;
        $lat = trim($lat);
        $lng = trim($lng);
        if ($lat === "" || $lng === "") return false;
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) return false;
        return [round((float)$lat, 7), round((float)$lng, 7)];
    }

    public function saveFarm()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $farm = null;
        if ($farmId) {
            $farm = $this->getOwnedFarm($farmId);
            if (!$farm) {
                http_response_code(404);
                echo "Farm not found.";
                return;
            }
        }

        $error = "";
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $farmName = trim($_POST["farm_name"] ?? "");
            $location = trim($_POST["location"] ?? "");
            $areaSize = trim($_POST["area_size"] ?? "");
            $coords = $this->postedCoordinates();
            if ($farmName === "" || strlen($farmName) > 100 || $location === "" || strlen($location) > 255 || !is_numeric($areaSize) || (float)$areaSize <= 0) {
                $error = "Enter a farm name, location, and area greater than zero.";
            } elseif ($coords === false) {
                $error = "The map point is not valid. Pick a point on the map or enter coordinates like 36.8065, 10.1815.";
            } else {
                $upload = $this->receiveImage($farm["image_path"] ?? null);
                if ($upload["error"] !== "") {
                    $error = $upload["error"];
                    $farm = array_merge($farm ?: [], ["farm_name" => $farmName, "location" => $location, "area_size" => $areaSize, "latitude" => $_POST["latitude"] ?? "", "longitude" => $_POST["longitude"] ?? ""]);
                    require __DIR__ . "/../views/frontoffice/farmForm.php";
                    return;
                }
                $farmModel = new Farm($farmName, $location, $areaSize, $_SESSION["user_id"], $farmId, 0, $coords[0], $coords[1]);
                if ($farm) {
                    $stmt = $this->pdo->prepare("UPDATE farms SET farm_name = ?, location = ?, area_size = ?, latitude = ?, longitude = ?, image_path = ? WHERE farm_id = ? AND user_id = ?");
                    $stmt->execute([$farmModel->getFarmName(), $farmModel->getLocation(), $farmModel->getAreaSize(), $farmModel->getLatitude(), $farmModel->getLongitude(), $upload["path"], $farmModel->getFarmId(), $farmModel->getUserId()]);
                } else {
                    $stmt = $this->pdo->prepare("INSERT INTO farms (user_id, farm_name, location, area_size, latitude, longitude, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$farmModel->getUserId(), $farmModel->getFarmName(), $farmModel->getLocation(), $farmModel->getAreaSize(), $farmModel->getLatitude(), $farmModel->getLongitude(), $upload["path"]]);
                    $farmId = (int)$this->pdo->lastInsertId();
                }
                header("Location: index.php?action=farm&id=" . (int)$farmId);
                exit;
            }
            $farm = array_merge($farm ?: [], ["farm_name" => $farmName, "location" => $location, "area_size" => $areaSize, "latitude" => $_POST["latitude"] ?? "", "longitude" => $_POST["longitude"] ?? ""]);
        }
        require __DIR__ . "/../views/frontoffice/farmForm.php";
    }

    public function deleteFarm()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $farm = $farmId ? $this->getOwnedFarm($farmId) : null;
        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$farmId || !$farm) {
            header("Location: index.php?action=farms");
            exit;
        }
        $this->pdo->beginTransaction();
        try {
            if ($this->treesTableExists()) {
                $treePhotos = $this->pdo->prepare("SELECT image_path FROM trees WHERE farm_id = ?");
                $treePhotos->execute([$farmId]);
                $treePhotoRows = $treePhotos->fetchAll();
                $this->pdo->prepare("DELETE FROM trees WHERE farm_id = ?")->execute([$farmId]);
            }
            $this->pdo->prepare("DELETE FROM farms WHERE farm_id = ? AND user_id = ?")->execute([$farmId, $_SESSION["user_id"]]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        if (isset($treePhotoRows)) {
            foreach ($treePhotoRows as $treePhoto) {
                $path = $treePhoto["image_path"] ?? null;
                if ($path && strpos($path, "assets/images/trees/") === 0) {
                    $file = __DIR__ . "/../" . $path;
                    if (is_file($file)) @unlink($file);
                }
            }
        }
        $this->deleteImage($farm["image_path"] ?? null);
        header("Location: index.php?action=farms");
        exit;
    }

    public function farm()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $farm = $farmId ? $this->getOwnedFarm($farmId) : false;
        if (!$farm) {
            http_response_code(404);
            echo "Farm not found.";
            return;
        }
        $trees = [];
        $treesTableAvailable = $this->treesTableExists();
        if ($treesTableAvailable) {
            $stmt = $this->pdo->prepare("SELECT * FROM trees WHERE farm_id = ? ORDER BY tree_type, farm_tree_id");
            $stmt->execute([$farmId]);
            $trees = $stmt->fetchAll();
        }
        $farm["tree_type_count"] = count(array_unique(array_column($trees, "tree_type")));
        $pager = new Paginator(count($trees));
        $trees = $pager->slice($trees);
        require __DIR__ . "/../views/farms/show.php";
    }

    public function adminUserFarms()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $stmt = $this->pdo->prepare("SELECT user_id, name, mail, role FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $managedUser = $stmt->fetch();
        if (!$managedUser) {
            header("Location: index.php?action=users");
            exit;
        }
        $stmt = $this->pdo->prepare("SELECT * FROM farms WHERE user_id = ? ORDER BY farm_id DESC");
        $stmt->execute([$userId]);
        $farms = $stmt->fetchAll();
        $pager = new Paginator(count($farms));
        $farms = $pager->slice($farms);
        $hasTreesTable = $this->treesTableExists();
        if ($hasTreesTable && $farms) {
            $counts = $this->pdo->prepare("SELECT farm_id, COUNT(DISTINCT tree_type) AS tree_type_count FROM trees WHERE farm_id IN (" . implode(",", array_fill(0, count($farms), "?")) . ") GROUP BY farm_id");
            $counts->execute(array_column($farms, "farm_id"));
            $countByFarm = array_column($counts->fetchAll(), "tree_type_count", "farm_id");
            foreach ($farms as &$farm) {
                $farm["tree_type_count"] = (int)($countByFarm[$farm["farm_id"]] ?? 0);
            }
            unset($farm);
        }
        require __DIR__ . "/../views/backoffice/user_farms.php";
    }

    public function adminSaveFarm()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
        $farmId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $stmt = $this->pdo->prepare("SELECT user_id, name, mail, role FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $managedUser = $stmt->fetch();
        if (!$managedUser) {
            header("Location: index.php?action=users");
            exit;
        }
        $farm = null;
        if ($farmId) {
            $stmt = $this->pdo->prepare("SELECT * FROM farms WHERE farm_id = ? AND user_id = ?");
            $stmt->execute([$farmId, $userId]);
            $farm = $stmt->fetch();
            if (!$farm) {
                header("Location: index.php?action=adminUserFarms&id=" . (int)$userId);
                exit;
            }
        }
        $error = "";
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $farmName = trim($_POST["farm_name"] ?? "");
            $location = trim($_POST["location"] ?? "");
            $areaSize = trim($_POST["area_size"] ?? "");
            $coords = $this->postedCoordinates();
            if ($farmName === "" || strlen($farmName) > 100 || $location === "" || strlen($location) > 255 || !is_numeric($areaSize) || (float)$areaSize <= 0) {
                $error = "Enter a farm name, location, and area greater than zero.";
            } elseif ($coords === false) {
                $error = "The map point is not valid. Pick a point on the map or enter coordinates like 36.8065, 10.1815.";
            } else {
                $farmModel = new Farm($farmName, $location, $areaSize, $userId, $farmId, 0, $coords[0], $coords[1]);
                if ($farm) {
                    $stmt = $this->pdo->prepare("UPDATE farms SET farm_name = ?, location = ?, area_size = ?, latitude = ?, longitude = ? WHERE farm_id = ? AND user_id = ?");
                    $stmt->execute([$farmModel->getFarmName(), $farmModel->getLocation(), $farmModel->getAreaSize(), $farmModel->getLatitude(), $farmModel->getLongitude(), $farmModel->getFarmId(), $farmModel->getUserId()]);
                } else {
                    $stmt = $this->pdo->prepare("INSERT INTO farms (user_id, farm_name, location, area_size, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$farmModel->getUserId(), $farmModel->getFarmName(), $farmModel->getLocation(), $farmModel->getAreaSize(), $farmModel->getLatitude(), $farmModel->getLongitude()]);
                }
                header("Location: index.php?action=adminUserFarms&id=" . (int)$userId);
                exit;
            }
            $farm = array_merge($farm ?: [], ["farm_name" => $farmName, "location" => $location, "area_size" => $areaSize, "latitude" => $_POST["latitude"] ?? "", "longitude" => $_POST["longitude"] ?? ""]);
        }
        require __DIR__ . "/../views/backoffice/user_farm_form.php";
    }

    public function adminDeleteFarm()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
        $farmId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if ($_SERVER["REQUEST_METHOD"] === "POST" && $userId && $farmId) {
            $check = $this->pdo->prepare("SELECT farm_id FROM farms WHERE farm_id = ? AND user_id = ?");
            $check->execute([$farmId, $userId]);
            if (!$check->fetch()) {
                header("Location: index.php?action=adminUserFarms&id=" . (int)$userId);
                exit;
            }
            $this->pdo->beginTransaction();
            try {
                if ($this->treesTableExists()) {
                    $this->pdo->prepare("DELETE FROM trees WHERE farm_id = ?")->execute([$farmId]);
                }
                $this->pdo->prepare("DELETE FROM farms WHERE farm_id = ? AND user_id = ?")->execute([$farmId, $userId]);
                $this->pdo->commit();
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }
        header("Location: index.php?action=adminUserFarms&id=" . (int)$userId);
        exit;
    }
}
