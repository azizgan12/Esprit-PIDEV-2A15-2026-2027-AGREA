<?php

require_once __DIR__ . "/../models/TreeStats.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Tree.php";
require_once __DIR__ . "/../config/ai.php";

class TreeController
{
    private $pdo;
    private $uploadDir;
    private $allowedMime = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
        $this->uploadDir = __DIR__ . "/../assets/images/trees/";
        if ($this->treesTableExists()) {
            $this->ensureColumn("trees", "image_path", "VARCHAR(255) NULL DEFAULT NULL");
        }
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

    public function saveTree()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $farm = $farmId ? $this->getOwnedFarm($farmId) : false;
        if (!$farm) {
            http_response_code(404);
            echo "Farm not found.";
            return;
        }
        $trees = $this->loadFarmTrees($farmId);

        // Coming from leaf recognition: offer a new row with the type filled in.
        $add = $_GET["add"] ?? "";
        if ($_SERVER["REQUEST_METHOD"] === "GET" && is_string($add)) {
            $add = agrea_ai_clean($add, 100);
            if ($add !== "" && count($trees) < 50 && !$this->hasTreeType($trees, $add)) {
                $trees[] = ["tree_type" => $add, "quantity" => "", "area_size" => "", "planting_year" => ""];
            }
        }

        $this->renderTreeCollectionForm(
            $farm,
            $trees,
            "index.php?action=saveTree&farm_id=" . (int)$farmId,
            "index.php?action=farm&id=" . (int)$farmId,
            __DIR__ . "/../views/frontoffice/treeForm.php"
        );
    }

    private function hasTreeType(array $trees, string $name): bool
    {
        $key = static fn($value) => function_exists("mb_strtolower") ? mb_strtolower(trim((string)$value)) : strtolower(trim((string)$value));
        foreach ($trees as $tree) {
            if ($key($tree["tree_type"]) === $key($name)) {
                return true;
            }
        }
        return false;
    }

    /** Farmer uploads a leaf photo and the AI names the tree. The photo is not stored. */
    public function identifyTree()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $farm = $farmId ? $this->getOwnedFarm($farmId) : false;
        if (!$farm) {
            http_response_code(404);
            echo "Farm not found.";
            return;
        }

        $configured = !agrea_ai_is_demo();
        $error = "";
        $result = null;
        $preview = "";

        if ($configured && $_SERVER["REQUEST_METHOD"] === "POST") {
            try {
                [$path, $mime] = $this->uploadedLeaf();
                $preview = "data:" . $mime . ";base64," . base64_encode((string)file_get_contents($path));
                $result = agrea_ai_identify_leaf($path, $mime);
            } catch (AgreaAiException $e) {
                $error = $e->getMessage();
            }
        }

        $alreadyRecorded = $result && $result["is_leaf"]
            && $this->hasTreeType($this->loadFarmTrees($farmId), $result["name"]);
        $treesTableAvailable = $this->treesTableExists();
        require __DIR__ . "/../views/farms/identify.php";
    }

    /** @return array{0:string,1:string} temporary path and MIME type of a valid photo */
    private function uploadedLeaf(): array
    {
        $file = $_FILES["leaf"] ?? null;
        if (!$file || !is_int($file["error"]) || $file["error"] === UPLOAD_ERR_NO_FILE) {
            throw new AgreaAiException("Choose a photo of a leaf.");
        }
        if (in_array($file["error"], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file["size"] > 4 * 1024 * 1024) {
            throw new AgreaAiException("The photo must be 4 MB or smaller.");
        }
        if ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
            throw new AgreaAiException("The photo could not be uploaded. Please try again.");
        }
        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if (!in_array($mime, ["image/jpeg", "image/png", "image/webp"], true)) {
            throw new AgreaAiException("Only JPG, PNG and WEBP photos are accepted.");
        }
        return [$file["tmp_name"], $mime];
    }

    private function receiveTreeImage(int $index, ?string $currentPath): array
    {
        $files = $_FILES["trees"] ?? null;
        if (!is_array($files) || !isset($files["error"]["$index"]["photo"])) {
            return ["path" => $currentPath, "error" => ""];
        }
        $errorCode = $files["error"]["$index"]["photo"];
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ["path" => $currentPath, "error" => ""];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ["path" => $currentPath, "error" => "One tree photo could not be uploaded. Try again."];
        }
        $file = [
            "tmp_name" => $files["tmp_name"]["$index"]["photo"],
            "size" => $files["size"]["$index"]["photo"],
        ];
        if ($file["size"] > 4 * 1024 * 1024) {
            return ["path" => $currentPath, "error" => "Each tree photo must be smaller than 4 MB."];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if (!isset($this->allowedMime[$mime]) || !is_uploaded_file($file["tmp_name"])) {
            return ["path" => $currentPath, "error" => "Only JPG, PNG and WEBP tree photos are accepted."];
        }
        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            return ["path" => $currentPath, "error" => "The tree photo folder is not writable on the server."];
        }
        $filename = bin2hex(random_bytes(16)) . "." . $this->allowedMime[$mime];
        if (!move_uploaded_file($file["tmp_name"], $this->uploadDir . $filename)) {
            return ["path" => $currentPath, "error" => "One tree photo could not be saved on the server."];
        }
        if ($currentPath && strpos($currentPath, "assets/images/trees/") === 0) {
            $old = __DIR__ . "/../" . $currentPath;
            if (is_file($old)) @unlink($old);
        }
        return ["path" => "assets/images/trees/" . $filename, "error" => ""];
    }

    private function deleteTreeImages(array $oldTrees, array $keptPaths): void
    {
        foreach ($oldTrees as $old) {
            $path = $old["image_path"] ?? null;
            if ($path && !in_array($path, $keptPaths, true) && strpos($path, "assets/images/trees/") === 0) {
                $file = __DIR__ . "/../" . $path;
                if (is_file($file)) @unlink($file);
            }
        }
    }

    private function loadFarmTrees($farmId)
    {
        if (!$this->treesTableExists()) {
            return [];
        }
        $stmt = $this->pdo->prepare("SELECT * FROM trees WHERE farm_id = ? ORDER BY tree_type, farm_tree_id");
        $stmt->execute([$farmId]);
        return $stmt->fetchAll();
    }

    private function renderTreeCollectionForm($farm, $trees, $formAction, $backUrl, $viewPath)
    {
        $error = "";
        if (!$this->treesTableExists()) {
            $error = "Tree storage is not set up yet. Apply database/schema.sql to enable tree records.";
        } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
            $count = filter_var($_POST["tree_type_count"] ?? null, FILTER_VALIDATE_INT);
            $submittedTrees = $_POST["trees"] ?? [];
            if ($count === false || $count < 1 || $count > 50 || !is_array($submittedTrees) || count($submittedTrees) !== $count) {
                $error = "Choose between 1 and 50 tree types and complete each type.";
                $trees = is_array($submittedTrees)
                    ? array_map(static fn($item) => is_array($item) ? $item : [], array_values($submittedTrees))
                    : [];
            } else {
                $models = [];
                $imagePaths = [];
                $seenTypes = [];
                $currentYear = (int)date("Y");
                foreach ($submittedTrees as $index => $item) {
                    if (!is_array($item) || !is_scalar($item["tree_type"] ?? null) || !is_scalar($item["quantity"] ?? null) || !is_scalar($item["area_size"] ?? null) || !is_scalar($item["planting_year"] ?? null)) {
                        $error = "Complete all tree details before saving.";
                        break;
                    }
                    $treeType = trim((string)$item["tree_type"]);
                    $quantity = filter_var($item["quantity"], FILTER_VALIDATE_INT);
                    $areaSize = $item["area_size"];
                    $plantingYear = filter_var($item["planting_year"], FILTER_VALIDATE_INT);
                    $typeKey = function_exists("mb_strtolower") ? mb_strtolower($treeType) : strtolower($treeType);
                    if ($treeType === "" || strlen($treeType) > 100 || isset($seenTypes[$typeKey]) || $quantity === false || $quantity < 1 || !is_numeric($areaSize) || (float)$areaSize <= 0 || $plantingYear === false || $plantingYear < 1901 || $plantingYear > $currentYear) {
                        $error = "Enter a unique tree type, positive quantity and area, and a valid planting year for every row.";
                        break;
                    }
                    $currentPath = is_string($item["image_path"] ?? null) ? $item["image_path"] : null;
                    $upload = $this->receiveTreeImage((int)$index, $currentPath);
                    if ($upload["error"] !== "") {
                        $error = $upload["error"];
                        break;
                    }
                    $seenTypes[$typeKey] = true;
                    $models[] = new Tree($farm["farm_id"], $treeType, $quantity, $areaSize, $plantingYear);
                    $imagePaths[] = $upload["path"];
                }

                if ($error === "") {
                    $this->pdo->beginTransaction();
                    try {
                        $oldTrees = $this->loadFarmTrees($farm["farm_id"]);
                        $this->pdo->prepare("DELETE FROM trees WHERE farm_id = ?")->execute([$farm["farm_id"]]);
                        $insert = $this->pdo->prepare("INSERT INTO trees (farm_id, tree_type, quantity, area_size, planting_year, image_path) VALUES (?, ?, ?, ?, ?, ?)");
                        foreach ($models as $modelIndex => $tree) {
                            $insert->execute([
                                $tree->getFarmId(),
                                $tree->getTreeType(),
                                $tree->getQuantity(),
                                $tree->getAreaSize(),
                                $tree->getPlantingYear(),
                                $imagePaths[$modelIndex]
                            ]);
                        }
                        $this->pdo->commit();
                        $this->deleteTreeImages($oldTrees, $imagePaths);
                        header("Location: " . $backUrl);
                        exit;
                    } catch (Throwable $e) {
                        $this->pdo->rollBack();
                        throw $e;
                    }
                }
                $trees = array_map(static fn($item) => is_array($item) ? $item : [], $submittedTrees);
            }
        }

        if (!$trees) {
            $trees = [["tree_type" => "", "quantity" => "", "area_size" => "", "planting_year" => ""]];
        }
        $treeTypeCount = count($trees);
        require $viewPath;
    }

    public function deleteTree()
    {
        $this->requireFarmAccess();
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $treeId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$farmId || !$treeId || !$this->getOwnedFarm($farmId) || !$this->treesTableExists()) {
            header("Location: index.php?action=farms");
            exit;
        }
        $find = $this->pdo->prepare("SELECT image_path FROM trees WHERE farm_tree_id = ? AND farm_id = ?");
        $find->execute([$treeId, $farmId]);
        $tree = $find->fetch();
        $stmt = $this->pdo->prepare("DELETE FROM trees WHERE farm_tree_id = ? AND farm_id = ?");
        $stmt->execute([$treeId, $farmId]);
        if ($tree && !empty($tree["image_path"])) {
            $this->deleteTreeImages([$tree], []);
        }
        header("Location: index.php?action=farm&id=" . (int)$farmId);
        exit;
    }

    public function adminFarmTrees()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $farm = false;
        if ($userId && $farmId) {
            $stmt = $this->pdo->prepare("SELECT f.*, u.name AS owner_name FROM farms f JOIN users u ON u.user_id = f.user_id WHERE f.farm_id = ? AND f.user_id = ?");
            $stmt->execute([$farmId, $userId]);
            $farm = $stmt->fetch();
        }
        if (!$farm) {
            header("Location: index.php?action=users");
            exit;
        }
        $hasTreesTable = $this->treesTableExists();
        $trees = $this->loadFarmTrees($farmId);
        $pager = new Paginator(count($trees));
        $trees = $pager->slice($trees);
        require __DIR__ . "/../views/backoffice/user_farm_trees.php";
    }

    public function adminSaveTrees()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $stmt = $this->pdo->prepare("SELECT f.*, u.name AS owner_name FROM farms f JOIN users u ON u.user_id = f.user_id WHERE f.farm_id = ? AND f.user_id = ?");
        $stmt->execute([$farmId, $userId]);
        $farm = $stmt->fetch();
        if (!$farm) {
            header("Location: index.php?action=users");
            exit;
        }
        $this->renderTreeCollectionForm(
            $farm,
            $this->loadFarmTrees($farmId),
            "index.php?action=adminSaveTrees&user_id=" . (int)$userId . "&farm_id=" . (int)$farmId,
            "index.php?action=adminFarmTrees&user_id=" . (int)$userId . "&farm_id=" . (int)$farmId,
            __DIR__ . "/../views/backoffice/user_trees_form.php"
        );
    }

    public function adminDeleteTree()
    {
        $this->checkAdmin();
        $userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
        $farmId = filter_input(INPUT_GET, "farm_id", FILTER_VALIDATE_INT);
        $treeId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if ($_SERVER["REQUEST_METHOD"] === "POST" && $userId && $farmId && $treeId && $this->treesTableExists()) {
            $stmt = $this->pdo->prepare("SELECT t.farm_tree_id FROM trees t JOIN farms f ON f.farm_id = t.farm_id WHERE t.farm_tree_id = ? AND t.farm_id = ? AND f.user_id = ?");
            $stmt->execute([$treeId, $farmId, $userId]);
            if ($stmt->fetch()) {
                $stmt = $this->pdo->prepare("DELETE FROM trees WHERE farm_tree_id = ? AND farm_id = ?");
                $stmt->execute([$treeId, $farmId]);
            }
        }
        header("Location: index.php?action=adminFarmTrees&user_id=" . (int)$userId . "&farm_id=" . (int)$farmId);
        exit;
    }

    /** Admin: statistics about every tree record in the database. */
    public function treeStats()
    {
        $this->checkAdmin();
        $treesTableAvailable = $this->treesTableExists();
        $rows = [];
        $totalFarms = 0;
        if ($treesTableAvailable) {
            $rows = $this->pdo->query(
                "SELECT t.farm_tree_id, t.farm_id, t.tree_type, t.quantity, t.area_size, t.planting_year,
                        f.user_id, f.farm_name, f.location, f.latitude, f.longitude, u.name AS owner_name
                 FROM trees t
                 JOIN farms f ON f.farm_id = t.farm_id
                 LEFT JOIN users u ON u.user_id = f.user_id
                 ORDER BY t.tree_type, f.farm_name"
            )->fetchAll();
            $totalFarms = (int)$this->pdo->query("SELECT COUNT(*) FROM farms")->fetchColumn();
        }
        $currentYear = (int)date("Y");
        $stats = TreeStats::build($rows, $currentYear, $totalFarms);

        if (($_GET["export"] ?? "") === "csv") {
            header("Content-Type: text/csv; charset=UTF-8");
            header("Content-Disposition: attachment; filename=agrea-trees-" . date("Y-m-d") . ".csv");
            $out = fopen("php://output", "w");
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ["Tree type", "Farm", "Owner", "Location", "State / governorate", "Quantity", "Area (ha)", "Planting year", "Age (years)", "Latitude", "Longitude"]);
            foreach ($rows as $r) {
                $safe = static fn($v) => is_string($v) && $v !== "" && strpos("=+-@", $v[0]) !== false ? "'" . $v : $v;
                fputcsv($out, [$safe($r["tree_type"]), $safe($r["farm_name"]), $safe((string)$r["owner_name"]), $safe($r["location"]), TreeStats::region((string)$r["location"]),
                    (int)$r["quantity"], $r["area_size"], $r["planting_year"], max(0, $currentYear - (int)$r["planting_year"]), $r["latitude"], $r["longitude"]]);
            }
            fclose($out);
            exit;
        }

        require __DIR__ . "/../views/backoffice/tree_stats.php";
    }
}
