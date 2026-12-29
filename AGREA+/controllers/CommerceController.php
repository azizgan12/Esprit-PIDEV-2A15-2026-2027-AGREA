<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/audit.php";

class CommerceController
{
    public const CATEGORIES = [
        "milk" => "Milk",
        "olive_oil" => "Olive oil",
        "fruit" => "Fruits",
        "vegetable" => "Vegetables",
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
        $this->uploadDir = __DIR__ . "/../assets/images/products/";
        try {
            $this->pdo->exec("ALTER TABLE commerce_products ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL DEFAULT NULL");
        } catch (Throwable $error) {
            error_log("AGREA commerce setup: " . $error->getMessage());
        }
    }

    private function requireLogin(): void
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function requireSeller(): void
    {
        $this->requireLogin();
        if (!in_array($_SESSION["role"] ?? "", ["farmer", "supplier", "admin"], true)) {
            http_response_code(403);
            echo "Farmer, supplier, or administrator access required.";
            exit;
        }
    }

    private function inputString(array $input, string $key): string
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : "";
    }

    private function product(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM commerce_products WHERE product_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function canManage(array $product): bool
    {
        return (int)$product["seller_id"] === (int)$_SESSION["user_id"]
            || ($_SESSION["role"] ?? "") === "admin";
    }

    private function receiveImage(string $field, ?string $currentPath): array
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
            return ["path" => $currentPath, "error" => ""];
        }

        $file = $_FILES[$field];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            return ["path" => $currentPath, "error" => "The photo could not be uploaded. Try again."];
        }
        if ($file["size"] > $this->maxUploadBytes) {
            return ["path" => $currentPath, "error" => "The photo must be smaller than 4 MB."];
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if (!isset($this->allowedMime[$mime]) || !is_uploaded_file($file["tmp_name"])) {
            return ["path" => $currentPath, "error" => "Only JPG, PNG and WEBP photos are accepted."];
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            return ["path" => $currentPath, "error" => "The product photo folder is not writable on the server."];
        }

        $filename = bin2hex(random_bytes(16)) . "." . $this->allowedMime[$mime];
        if (!move_uploaded_file($file["tmp_name"], $this->uploadDir . $filename)) {
            return ["path" => $currentPath, "error" => "The photo could not be saved on the server."];
        }

        if ($currentPath && strpos($currentPath, "assets/images/products/") === 0) {
            $old = __DIR__ . "/../" . $currentPath;
            if (is_file($old)) {
                @unlink($old);
            }
        }

        return ["path" => "assets/images/products/" . $filename, "error" => ""];
    }

    private function deleteImage(?string $path): void
    {
        if (!$path || strpos($path, "assets/images/products/") !== 0) {
            return;
        }
        $file = __DIR__ . "/../" . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function moneyCents(string $value): ?int
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value)) {
            return null;
        }
        $parts = explode(".", $value, 2);
        $fraction = str_pad($parts[1] ?? "", 2, "0");
        return ((int)$parts[0] * 100) + (int)$fraction;
    }

    private function cartState(): array
    {
        $cart = $_SESSION["commerce_cart"] ?? [];
        if (!is_array($cart) || !isset($cart["seller_id"], $cart["items"]) || !is_array($cart["items"])) {
            return ["seller_id" => null, "items" => []];
        }
        return $cart;
    }

    public function shop(): void
    {
        $this->requireLogin();
        $category = $this->inputString($_GET, "category");
        $search = $this->inputString($_GET, "q");
        $isAdmin = ($_SESSION["role"] ?? "") === "admin";
        $sql = "SELECT p.*, u.name AS seller_name FROM commerce_products p
                JOIN users u ON u.user_id = p.seller_id
                WHERE (p.is_active = 1 OR p.seller_id = ? OR ? = 1)";
        $params = [(int)$_SESSION["user_id"], $isAdmin ? 1 : 0];
        if (isset(self::CATEGORIES[$category])) {
            $sql .= " AND p.category = ?";
            $params[] = $category;
        }
        if ($search !== "") {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $like = "%" . $search . "%";
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY p.created_at DESC, p.product_id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $cart = $this->cartState();
        $pager = new Paginator(count($products));
        $products = $pager->slice($products);
        require __DIR__ . "/../views/commerce/shop.php";
    }

    public function productSave(): void
    {
        $this->requireSeller();
        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $product = $id ? $this->product((int)$id) : null;
        if ($id && (!$product || !$this->canManage($product))) {
            http_response_code($product ? 403 : 404);
            echo $product ? "You cannot manage this product." : "Product not found.";
            return;
        }

        $error = "";
        $values = $product ?: [
            "name" => "", "category" => "milk", "description" => "",
            "price" => "", "unit" => "litre", "stock" => 0, "is_active" => 1,
        ];
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $name = $this->inputString($_POST, "name");
            $category = $this->inputString($_POST, "category");
            $description = $this->inputString($_POST, "description");
            $price = $this->inputString($_POST, "price");
            $unit = $this->inputString($_POST, "unit");
            $stock = filter_var($_POST["stock"] ?? null, FILTER_VALIDATE_INT);
            $active = ($_POST["is_active"] ?? "") === "1" ? 1 : 0;
            $cents = $this->moneyCents($price);
            $imagePath = $product["image_path"] ?? null;
            $upload = $this->receiveImage("photo", $imagePath);
            $imagePath = $upload["path"];

            if ($upload["error"] !== "") {
                $error = $upload["error"];
            } elseif (!$product && empty($imagePath)) {
                $error = "A product photo is required.";
            } elseif ($name === "" || strlen($name) > 160) {
                $error = "Product name is required and must be 160 characters or fewer.";
            } elseif (!isset(self::CATEGORIES[$category])) {
                $error = "Choose milk, olive oil, fruits, or vegetables.";
            } elseif (strlen($description) < 10 || strlen($description) > 4000) {
                $error = "Description is required and must contain 10 to 4,000 characters.";
            } elseif ($cents === null || $cents < 1 || $cents > 999999999999) {
                $error = "Enter a valid price greater than zero with up to two decimals.";
            } elseif ($unit === "" || strlen($unit) > 40 || !preg_match('/^[\pL\pN ._-]+$/u', $unit)) {
                $error = "Enter a valid unit of measure (up to 40 letters or numbers).";
            } elseif ($stock === false || $stock < 0 || $stock > 1000000) {
                $error = "Stock must be a whole number between 0 and 1,000,000.";
            } else {
                $priceValue = number_format($cents / 100, 2, ".", "");
                if ($product) {
                    $this->pdo->prepare("
                        UPDATE commerce_products
                        SET name = ?, category = ?, description = ?, price = ?, unit = ?, stock = ?,
                            is_active = ?, image_path = ?, updated_at = NOW()
                        WHERE product_id = ?
                    ")->execute([$name, $category, $description, $priceValue, $unit, $stock, $active, $imagePath, $id]);
                } else {
                    $this->pdo->prepare("
                        INSERT INTO commerce_products
                        (seller_id, name, category, description, price, unit, stock, is_active, image_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        (int)$_SESSION["user_id"], $name, $category, $description,
                        $priceValue, $unit, $stock, $active, $imagePath,
                    ]);
                    $newProductId = (int)$this->pdo->lastInsertId();
                }
                require_once __DIR__ . "/../config/notify.php";
                if ((int)$stock > 0 && (!$product || (int)$product["stock"] < 1)) {
                    $notifyId = $product ? (int)$id : (int)($newProductId ?? 0);
                    if ($notifyId > 0) {
                        agrea_notify_watchers($this->pdo, "product", $notifyId, "Back in the shop", $name . " is back in stock.", "index.php?action=shop");
                    }
                }
                header("Location: index.php?action=shop");
                exit;
            }
            $values = [
                "name" => $name, "category" => $category, "description" => $description,
                "price" => $price, "unit" => $unit, "stock" => $stock === false ? "" : $stock,
                "is_active" => $active,
            ];
        }
        require __DIR__ . "/../views/commerce/product_form.php";
    }

    public function productDelete(): void
    {
        $this->requireSeller();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            return;
        }

        $id = filter_var($_POST["product_id"] ?? null, FILTER_VALIDATE_INT);
        $product = $id ? $this->product((int)$id) : null;
        if (!$product) {
            http_response_code(404);
            echo "Product not found.";
            return;
        }
        if (!$this->canManage($product)) {
            http_response_code(403);
            echo "You cannot delete this product.";
            return;
        }

        $cart = $this->cartState();
        if (isset($cart["items"][(int)$id])) {
            unset($cart["items"][(int)$id]);
            if ($cart["items"]) {
                $_SESSION["commerce_cart"] = $cart;
            } else {
                unset($_SESSION["commerce_cart"]);
            }
        }

        $this->pdo->prepare("DELETE FROM commerce_products WHERE product_id = ?")->execute([(int)$id]);
        $this->deleteImage($product["image_path"] ?? null);
        header("Location: index.php?action=shop");
        exit;
    }

    public function cartAdd(): void
    {
        $this->requireLogin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            return;
        }
        $id = filter_var($_POST["product_id"] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT);
        $product = $id ? $this->product((int)$id) : null;
        if (!$product || !(int)$product["is_active"] || $quantity === false || $quantity < 1 || $quantity > 10000) {
            $_SESSION["commerce_error"] = "Choose an active product and a quantity from 1 to 10,000.";
            header("Location: index.php?action=shop");
            exit;
        }
        $cart = $this->cartState();
        if ($cart["seller_id"] !== null && (int)$cart["seller_id"] !== (int)$product["seller_id"]) {
            $_SESSION["commerce_error"] = "A cart can contain products from only one seller. Place or clear your current cart first.";
            header("Location: index.php?action=shop");
            exit;
        }
        $existing = (int)($cart["items"][$id] ?? 0);
        if ($existing + $quantity > (int)$product["stock"]) {
            $_SESSION["commerce_error"] = "Requested quantity exceeds the available stock.";
            header("Location: index.php?action=shop");
            exit;
        }
        $cart["seller_id"] = (int)$product["seller_id"];
        $cart["items"][$id] = $existing + $quantity;
        $_SESSION["commerce_cart"] = $cart;
        header("Location: index.php?action=cart");
        exit;
    }

    public function cart(): void
    {
        $this->requireLogin();
        $cart = $this->cartState();
        $error = $_SESSION["commerce_error"] ?? "";
        unset($_SESSION["commerce_error"]);
        $products = [];
        $totalCents = 0;
        if ($cart["items"]) {
            $ids = array_map("intval", array_keys($cart["items"]));
            $marks = implode(",", array_fill(0, count($ids), "?"));
            $stmt = $this->pdo->prepare("SELECT * FROM commerce_products WHERE product_id IN ($marks)");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $quantity = (int)$cart["items"][$product["product_id"]];
                $lineCents = (int)round((float)$product["price"] * 100) * $quantity;
                $product["cart_quantity"] = $quantity;
                $product["line_total"] = number_format($lineCents / 100, 2, ".", "");
                $totalCents += $lineCents;
                $products[] = $product;
            }
        }
        $total = number_format($totalCents / 100, 2, ".", "");
        require __DIR__ . "/../views/commerce/cart.php";
    }

    public function cartUpdate(): void
    {
        $this->requireLogin();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            return;
        }
        $clear = $this->inputString($_POST, "clear");
        $quantities = $_POST["quantities"] ?? [];
        $cart = $this->cartState();
        if ($clear === "1") {
            unset($_SESSION["commerce_cart"]);
        } elseif (is_array($quantities)) {
            foreach ($quantities as $rawId => $rawQuantity) {
                $id = filter_var($rawId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if (!$id || !array_key_exists($id, $cart["items"])) {
                    continue;
                }
                if ($quantity === false || $quantity < 1 || $quantity > 10000) {
                    $_SESSION["commerce_error"] = "Enter a quantity from 1 to 10,000, or use Clear cart to remove items.";
                    continue;
                }
                $product = $this->product((int)$id);
                if (!$product || !(int)$product["is_active"]
                    || (int)$product["seller_id"] !== (int)$cart["seller_id"]) {
                    $_SESSION["commerce_error"] = "A cart quantity was removed because it is no longer available.";
                    unset($cart["items"][$id]);
                    continue;
                }
                if ($quantity > (int)$product["stock"]) {
                    $_SESSION["commerce_error"] = "Requested quantity exceeds the available stock. Reduce the quantity and try again.";
                    continue;
                }
                $cart["items"][$id] = $quantity;
            }
            if (!$cart["items"]) {
                unset($_SESSION["commerce_cart"]);
            } else {
                $_SESSION["commerce_cart"] = $cart;
            }
        }
        header("Location: index.php?action=cart");
        exit;
    }

    public function checkout(): void
    {
        $this->requireLogin();
        $cart = $this->cartState();
        if (!$cart["items"]) {
            header("Location: index.php?action=cart");
            exit;
        }
        $totalCents = 0;
        $cartIds = array_map("intval", array_keys($cart["items"]));
        $cartMarks = implode(",", array_fill(0, count($cartIds), "?"));
        $cartStmt = $this->pdo->prepare("SELECT product_id, seller_id, price, stock, is_active FROM commerce_products WHERE product_id IN ($cartMarks)");
        $cartStmt->execute($cartIds);
        $currentProducts = [];
        foreach ($cartStmt->fetchAll(PDO::FETCH_ASSOC) as $product) {
            $currentProducts[(int)$product["product_id"]] = $product;
        }
        foreach ($cart["items"] as $rawId => $rawQuantity) {
            $id = (int)$rawId;
            $quantity = (int)$rawQuantity;
            $product = $currentProducts[$id] ?? null;
            if (!$product || !(int)$product["is_active"]
                || (int)$product["seller_id"] !== (int)$cart["seller_id"]
                || $quantity < 1 || $quantity > (int)$product["stock"]) {
                $_SESSION["commerce_error"] = "One or more cart items are no longer available. Review your cart.";
                header("Location: index.php?action=cart");
                exit;
            }
            $totalCents += (int)round((float)$product["price"] * 100) * $quantity;
        }
        $total = number_format($totalCents / 100, 2, ".", "");
        $error = "";
        $values = [
            "delivery_address" => "", "delivery_lat" => "", "delivery_lng" => "",
            "payment_method" => "cod", "expected_total" => $total,
        ];
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $address = $this->inputString($_POST, "delivery_address");
            $lat = $this->inputString($_POST, "delivery_lat");
            $lng = $this->inputString($_POST, "delivery_lng");
            $payment = $this->inputString($_POST, "payment_method");
            $expectedTotal = $this->inputString($_POST, "expected_total");
            $values = [
                "delivery_address" => $address, "delivery_lat" => $lat,
                "delivery_lng" => $lng, "payment_method" => $payment,
                "expected_total" => $expectedTotal,
            ];
            if ($payment === "flouci") {
                $error = "Secure Flouci checkout cannot be started because this merchant has no configured Flouci integration. No order was placed and no stock was changed. Choose cash on delivery or try again later.";
            } elseif ($payment !== "cod") {
                $error = "Choose a supported payment method.";
            } elseif ($address === "" || strlen($address) > 500) {
                $error = "Enter a delivery address (up to 500 characters).";
            } elseif (($lat === "") !== ($lng === "")) {
                $error = "Enter both coordinates, or leave both blank.";
            } elseif ($lat !== "" && (!is_numeric($lat) || !is_numeric($lng)
                || (float)$lat < -90 || (float)$lat > 90 || (float)$lng < -180 || (float)$lng > 180)) {
                $error = "Enter valid latitude and longitude coordinates.";
            } else {
                try {
                    $this->pdo->beginTransaction();
                    $locked = [];
                    $totalCents = 0;
                    foreach ($cart["items"] as $rawId => $rawQuantity) {
                        $id = filter_var($rawId, FILTER_VALIDATE_INT);
                        $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                        if (!$id || $quantity === false || $quantity < 1 || $quantity > 10000) {
                            throw new DomainException("A cart item has an invalid quantity. Please review your cart.");
                        }
                        $stmt = $this->pdo->prepare("SELECT * FROM commerce_products WHERE product_id = ? FOR UPDATE");
                        $stmt->execute([(int)$id]);
                        $product = $stmt->fetch(PDO::FETCH_ASSOC);
                        if (!$product || !(int)$product["is_active"]
                            || (int)$product["seller_id"] !== (int)$cart["seller_id"]
                            || $quantity > (int)$product["stock"]) {
                            throw new DomainException("Stock changed or a product is no longer available. Review your cart.");
                        }
                        $priceCents = (int)round((float)$product["price"] * 100);
                        $lineCents = $priceCents * $quantity;
                        if ($lineCents < 1 || $totalCents > 999999999999 - $lineCents) {
                            throw new DomainException("The order total is outside the supported range.");
                        }
                        $totalCents += $lineCents;
                        $locked[] = [$product, $quantity, $priceCents, $lineCents];
                    }
                    if (!$locked || (int)$cart["seller_id"] === (int)$_SESSION["user_id"]) {
                        throw new DomainException("A seller cannot place an order from their own shop.");
                    }
                    $expectedCents = $this->moneyCents($expectedTotal);
                    if ($expectedCents === null || $expectedCents !== $totalCents) {
                        $total = number_format($totalCents / 100, 2, ".", "");
                        $values["expected_total"] = $total;
                        throw new DomainException("A product price changed. Review your cart and confirm the current total.");
                    }
                    $total = number_format($totalCents / 100, 2, ".", "");
                    $this->pdo->prepare("
                        INSERT INTO commerce_orders
                        (customer_id, seller_id, status, payment_method, payment_status, total,
                         delivery_address, delivery_lat, delivery_lng)
                        VALUES (?, ?, 'pending', 'cod', 'unpaid', ?, ?, ?, ?)
                    ")->execute([
                        (int)$_SESSION["user_id"], (int)$cart["seller_id"], $total, $address,
                        $lat === "" ? null : $lat, $lng === "" ? null : $lng,
                    ]);
                    $orderId = (int)$this->pdo->lastInsertId();
                    $this->pdo->prepare("
                        INSERT INTO commerce_order_status_history
                            (order_id, changed_by, old_status, new_status)
                        VALUES (?, ?, NULL, 'pending')
                    ")->execute([$orderId, (int)$_SESSION["user_id"]]);
                    $insertItem = $this->pdo->prepare("
                        INSERT INTO commerce_order_items
                        (order_id, product_id, product_name, unit, quantity, unit_price, line_total)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $decrement = $this->pdo->prepare("
                        UPDATE commerce_products SET stock = stock - ?
                        WHERE product_id = ? AND stock >= ?
                    ");
                    foreach ($locked as [$product, $quantity, $priceCents, $lineCents]) {
                        $decrement->execute([$quantity, $product["product_id"], $quantity]);
                        if ($decrement->rowCount() !== 1) {
                            throw new DomainException("Stock changed while placing the order. Please try again.");
                        }
                        $insertItem->execute([
                            $orderId, $product["product_id"], $product["name"], $product["unit"],
                            $quantity, number_format($priceCents / 100, 2, ".", ""),
                            number_format($lineCents / 100, 2, ".", ""),
                        ]);
                    }
                    $this->pdo->commit();
                    unset($_SESSION["commerce_cart"]);
                    $_SESSION["commerce_success"] = "Cash-on-delivery order placed. No card payment was taken.";
                    header("Location: index.php?action=myOrders");
                    exit;
                } catch (DomainException $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    $error = $e->getMessage();
                } catch (PDOException $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    error_log("Commerce checkout failed: " . $e->getMessage());
                    $error = "The order could not be placed. No stock was reserved; please try again.";
                }
            }
        }
        require __DIR__ . "/../views/commerce/checkout.php";
    }

    public function myOrders(): void
    {
        $this->requireLogin();
        $stmt = $this->pdo->prepare("
            SELECT o.*, u.name AS seller_name
            FROM commerce_orders o JOIN users u ON u.user_id = o.seller_id
            WHERE o.customer_id = ? ORDER BY o.created_at DESC, o.order_id DESC
        ");
        $stmt->execute([(int)$_SESSION["user_id"]]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $pager = new Paginator(count($orders));
        $orders = $pager->slice($orders);
        $orderItems = $this->loadItems($orders);
        $statusHistory = $this->loadStatusHistory($orders);
        $success = $_SESSION["commerce_success"] ?? "";
        unset($_SESSION["commerce_success"]);
        require __DIR__ . "/../views/commerce/customer_orders.php";
    }

    /** Printable invoice (Export PDF via the browser print dialog). */
    public function orderInvoice(): void
    {
        $this->requireLogin();
        $orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        $userId = (int)$_SESSION["user_id"];
        $isAdmin = ($_SESSION["role"] ?? "") === "admin";
        $stmt = $this->pdo->prepare("
            SELECT o.*, c.name AS customer_name, c.mail AS customer_mail, c.phone_number AS customer_phone,
                   s.name AS seller_name, s.mail AS seller_mail
            FROM commerce_orders o
            JOIN users c ON c.user_id = o.customer_id
            JOIN users s ON s.user_id = o.seller_id
            WHERE o.order_id = ? AND (? = 1 OR o.customer_id = ? OR o.seller_id = ?)
        ");
        $stmt->execute([(int)$orderId, $isAdmin ? 1 : 0, $userId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            http_response_code(404);
            echo "Order not found.";
            return;
        }
        $orderItems = $this->loadItems([$order]);
        require __DIR__ . "/../views/commerce/invoice.php";
    }

    public function sellerOrders(): void
    {
        $this->requireSeller();
        if (($_SESSION["role"] ?? "") === "admin") {
            $stmt = $this->pdo->query("
                SELECT o.*, c.name AS customer_name, s.name AS seller_name
                FROM commerce_orders o
                JOIN users c ON c.user_id = o.customer_id
                JOIN users s ON s.user_id = o.seller_id
                ORDER BY o.created_at DESC, o.order_id DESC
            ");
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $this->pdo->prepare("
                SELECT o.*, c.name AS customer_name, s.name AS seller_name
                FROM commerce_orders o
                JOIN users c ON c.user_id = o.customer_id
                JOIN users s ON s.user_id = o.seller_id
                WHERE o.seller_id = ? ORDER BY o.created_at DESC, o.order_id DESC
            ");
            $stmt->execute([(int)$_SESSION["user_id"]]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $pager = new Paginator(count($orders));
        $orders = $pager->slice($orders);
        $orderItems = $this->loadItems($orders);
        $statusHistory = $this->loadStatusHistory($orders);
        require __DIR__ . "/../views/commerce/seller_orders.php";
    }

    private function loadItems(array $orders): array
    {
        if (!$orders) {
            return [];
        }
        $ids = array_map(function ($order) {
            return (int)$order["order_id"];
        }, $orders);
        $marks = implode(",", array_fill(0, count($ids), "?"));
        $stmt = $this->pdo->prepare("
            SELECT * FROM commerce_order_items WHERE order_id IN ($marks) ORDER BY order_item_id
        ");
        $stmt->execute($ids);
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $items[$item["order_id"]][] = $item;
        }
        return $items;
    }

    private function loadStatusHistory(array $orders): array
    {
        if (!$orders) {
            return [];
        }

        $ids = array_map(function ($order) {
            return (int)$order["order_id"];
        }, $orders);
        $marks = implode(",", array_fill(0, count($ids), "?"));
        $stmt = $this->pdo->prepare("
            SELECT order_id, old_status, new_status, changed_at
            FROM commerce_order_status_history
            WHERE order_id IN ($marks)
            ORDER BY history_id
        ");
        $stmt->execute($ids);

        $history = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $entry) {
            $history[$entry["order_id"]][] = $entry;
        }
        return $history;
    }

    public function orderStatus(): void
    {
        $this->requireSeller();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            return;
        }
        $id = filter_var($_POST["order_id"] ?? null, FILTER_VALIDATE_INT);
        $next = $this->inputString($_POST, "status");
        $allowed = [
            "pending" => ["confirmed", "cancelled"],
            "confirmed" => ["processing", "cancelled"],
            "processing" => ["shipped"],
            "shipped" => ["delivered"],
            "delivered" => [],
            "cancelled" => [],
        ];
        if (!$id || !in_array($next, ["confirmed", "processing", "shipped", "delivered", "cancelled"], true)) {
            http_response_code(400);
            echo "Invalid order status.";
            return;
        }
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("SELECT * FROM commerce_orders WHERE order_id = ? FOR UPDATE");
            $stmt->execute([(int)$id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order
                || (($_SESSION["role"] ?? "") !== "admin"
                    && (int)$order["seller_id"] !== (int)$_SESSION["user_id"])
                || !in_array($next, $allowed[$order["status"]] ?? [], true)) {
                $this->pdo->rollBack();
                http_response_code(403);
                echo "This order cannot be changed to that status.";
                return;
            }
            if ($next === "cancelled") {
                $items = $this->pdo->prepare("
                    SELECT product_id, quantity FROM commerce_order_items
                    WHERE order_id = ? AND product_id IS NOT NULL FOR UPDATE
                ");
                $items->execute([(int)$id]);
                $restore = $this->pdo->prepare("
                    UPDATE commerce_products SET stock = stock + ? WHERE product_id = ?
                ");
                foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                    $restore->execute([(int)$item["quantity"], (int)$item["product_id"]]);
                }
            }
            $this->pdo->prepare("UPDATE commerce_orders SET status = ?, updated_at = NOW() WHERE order_id = ?")
                ->execute([$next, (int)$id]);
            $this->pdo->prepare("
                INSERT INTO commerce_order_status_history
                    (order_id, changed_by, old_status, new_status)
                VALUES (?, ?, ?, ?)
            ")->execute([
                (int)$id,
                (int)$_SESSION["user_id"],
                $order["status"],
                $next,
            ]);
            if (($_SESSION["role"] ?? "") === "admin") {
                agrea_record_admin_activity(
                    $this->pdo,
                    "order_status_updated",
                    "commerce_order",
                    (int)$id,
                    ["from" => $order["status"], "to" => $next]
                );
            }
            $this->pdo->commit();
            require_once __DIR__ . "/../config/notify.php";
            agrea_notify($this->pdo, (int)$order["customer_id"], "order", "Order #" . (int)$id . " is " . $next, "The seller updated your order status.", "index.php?action=myOrders");
            header("Location: index.php?action=sellerOrders");
            exit;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("Commerce status update failed: " . $e->getMessage());
            http_response_code(500);
            echo "The order status could not be updated.";
        }
    }
}
