<?php
$e = function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$error = $_SESSION["commerce_error"] ?? "";
unset($_SESSION["commerce_error"]);
$notifyFlash = $_SESSION["notify_flash"] ?? null;
unset($_SESSION["notify_flash"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Farm shop - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading">
        <div><h2>Farm shop</h2><p>Browse milk, olive oil, fruits and vegetables from AGREA farmers.</p></div>
        <div class="farm-actions">
            <a class="primary-action" href="index.php?action=cart">Cart (<?= count($cart["items"]) ?>)</a>
            <a class="primary-action" href="index.php?action=myOrders">My orders</a>
            <?php if (in_array($_SESSION["role"] ?? "", ["farmer", "supplier", "admin"], true)): ?>
                <a class="primary-action" href="index.php?action=productSave">Add product</a>
                <a class="primary-action" href="index.php?action=sellerOrders">Seller orders</a>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($error !== ""): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <?php if (!empty($notifyFlash)): ?><p class="agr-notify-flash" role="status"><?= $e($notifyFlash) ?></p><?php endif; ?>
    <nav aria-label="Product categories">
        <a href="index.php?action=shop">All</a>
        <?php foreach (CommerceController::CATEGORIES as $key => $label): ?>
            · <a href="index.php?action=shop&amp;category=<?= $e($key) ?>"><?= $e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" action="index.php" class="dashboard-section" novalidate>
        <input type="hidden" name="action" value="shop">
        <label for="q">Search products</label>
        <input id="q" name="q" type="search" value="<?= $e($_GET["q"] ?? "") ?>" data-rules="maxlen:120">
        <button type="submit">Search</button>
    </form>

    <?php if (!$products): ?>
        <section class="empty-state"><h3>No matching products</h3><p>Try another search or category.</p></section>
    <?php else: ?>
        <section class="eq-grid" aria-label="Products">
            <?php foreach ($products as $product): ?>
                <?php
                $isSeller = (int)$product["seller_id"] === (int)$_SESSION["user_id"];
                $canManage = $isSeller || ($_SESSION["role"] ?? "") === "admin";
                $available = (int)$product["stock"] > 0;
                ?>
                <article class="eq-card">
                    <?php if (!empty($product["image_path"])): ?>
                        <div class="eq-card-media">
                            <img src="<?= $e($product["image_path"]) ?>" alt="<?= $e($product["name"]) ?>" loading="lazy">
                        </div>
                    <?php endif; ?>
                    <div class="eq-card-body">
                        <span class="eq-card-category"><?= $e(CommerceController::CATEGORIES[$product["category"]] ?? "Product") ?></span>
                        <h3 data-no-translate><?= $e($product["name"]) ?></h3>
                        <?php if (!(int)$product["is_active"]): ?><p>Inactive listing</p><?php endif; ?>
                        <p data-no-translate><?= nl2br($e($product["description"])) ?></p>
                        <p><?= $e(number_format((float)$product["price"], 2)) ?> DT / <?= $e($product["unit"]) ?></p>
                        <p>Seller: <?= $e($product["seller_name"]) ?> · <?= $available ? "In stock: " . (int)$product["stock"] : "Out of stock" ?></p>
                        <?php if ($canManage): ?>
                            <a class="primary-action" href="index.php?action=productSave&amp;id=<?= (int)$product["product_id"] ?>">Edit product</a>
                            <form method="post" action="index.php?action=productDelete" onsubmit="return confirm('Delete this product and its photo?')" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$product["product_id"] ?>">
                                <button class="text-danger" type="submit">Delete product</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$canManage && !$available): ?>
                            <form class="agr-watch-form" method="post" action="index.php?action=watchItem">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type" value="product">
                                <input type="hidden" name="item_id" value="<?= (int)$product["product_id"] ?>">
                                <input type="hidden" name="back" value="index.php?action=shop">
                                <button class="agr-watch-btn" type="submit">Notify me when back in stock</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$isSeller && $available && (int)$product["is_active"]): ?>
                            <form method="post" action="index.php?action=cartAdd" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$product["product_id"] ?>">
                                <label for="quantity-<?= (int)$product["product_id"] ?>">Quantity</label>
                                <input id="quantity-<?= (int)$product["product_id"] ?>" name="quantity" type="text" inputmode="decimal" value="1" data-rules="required|number|int|min:1|max:<?= (int)$product["stock"] ?>">
                                <button type="submit">Add to cart</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <?= $pager->links() ?>
    <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
