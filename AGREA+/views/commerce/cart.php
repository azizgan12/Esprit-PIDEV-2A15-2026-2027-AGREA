<?php
$e = function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your cart - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading"><div><h2>Your cart</h2><p>Each order can contain products from one seller only.</p></div><a class="primary-action" href="index.php?action=shop">Continue shopping</a></header>
    <?php if ($error !== ""): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <?php if (!$products): ?>
        <section class="empty-state"><h3>Your cart is empty</h3><a class="primary-action" href="index.php?action=shop">Browse the shop</a></section>
    <?php else: ?>
        <section class="dashboard-section">
            <form method="post" action="index.php?action=cartUpdate" novalidate>
                <?= csrf_field() ?>
                <table>
                    <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Line total</th></tr></thead>
                    <tbody data-paginate>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= $e($product["name"]) ?> / <?= $e($product["unit"]) ?></td>
                            <td><?= $e(number_format((float)$product["price"], 2)) ?> DT</td>
                            <td><input aria-label="Quantity for <?= $e($product["name"]) ?>" name="quantities[<?= (int)$product["product_id"] ?>]" type="text" inputmode="decimal" value="<?= (int)$product["cart_quantity"] ?>" data-rules="number|int|min:1|max:<?= (int)$product["stock"] ?>"></td>
                            <td><?= $e($product["line_total"]) ?> DT</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th colspan="3">Total</th><th><?= $e($total) ?> DT</th></tr></tfoot>
                </table>
                <button class="cart-update-action" type="submit">Update quantities</button>
            </form>
            <form method="post" action="index.php?action=cartUpdate" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="clear" value="1">
                <button class="text-danger" type="submit">Clear cart</button>
            </form>
            <p><a class="primary-action" href="index.php?action=checkout">Continue to delivery and payment</a></p>
        </section>
    <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/pager.js?v=<?= filemtime(__DIR__ . "/../../assets/js/pager.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
