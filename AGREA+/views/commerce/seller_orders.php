<?php
$e = function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$directions = function (array $order): string {
    $destination = $order["delivery_lat"] !== null && $order["delivery_lng"] !== null
        ? $order["delivery_lat"] . "," . $order["delivery_lng"]
        : $order["delivery_address"];
    return "https://www.google.com/maps/dir/?api=1&destination=" . rawurlencode($destination);
};
$nextStatuses = [
    "pending" => ["confirmed", "cancelled"],
    "confirmed" => ["processing", "cancelled"],
    "processing" => ["shipped"],
    "shipped" => ["delivered"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seller orders - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading"><div><h2>Seller orders</h2><p><?= ($_SESSION["role"] ?? "") === "admin" ? "All marketplace orders." : "Orders placed for your products." ?></p></div><a class="primary-action" href="index.php?action=shop">Back to shop</a></header>
    <?php if (!$orders): ?><section class="empty-state"><h3>No orders to show</h3></section><?php endif; ?>
    <?php foreach ($orders as $order): ?>
        <section class="dashboard-section">
            <h3>Order #<?= (int)$order["order_id"] ?> · <?= $e(ucfirst($order["status"])) ?></h3>
            <p>Customer: <?= $e($order["customer_name"]) ?> · Seller: <?= $e($order["seller_name"]) ?></p>
            <h4>Status history</h4>
            <ol class="order-timeline">
                <?php foreach ($statusHistory[$order["order_id"]] ?? [[
                    "new_status" => $order["status"],
                    "changed_at" => $order["updated_at"] ?: $order["created_at"],
                ]] as $step): ?>
                    <li>
                        <strong><?= $e(ucfirst($step["new_status"])) ?></strong>
                        <time datetime="<?= $e(str_replace(" ", "T", $step["changed_at"])) ?>"><?= $e($step["changed_at"]) ?></time>
                    </li>
                <?php endforeach; ?>
            </ol>
            <p>Payment: <?= $e(strtoupper($order["payment_method"])) ?> (<?= $e($order["payment_status"]) ?>) · <?= $e(number_format((float)$order["total"], 2)) ?> DT</p>
            <p>Delivery address: <?= nl2br($e($order["delivery_address"])) ?></p>
            <p><a href="<?= $e($directions($order)) ?>" target="_blank" rel="noopener noreferrer">Open delivery directions in Google Maps</a></p>
              <p><a href="index.php?action=orderInvoice&amp;id=<?= (int)$order["order_id"] ?>" target="_blank" rel="noopener">Invoice PDF</a></p>
            <ul>
                <?php foreach ($orderItems[$order["order_id"]] ?? [] as $item): ?>
                    <li><?= $e($item["product_name"]) ?> — <?= (int)$item["quantity"] ?> <?= $e($item["unit"]) ?> × <?= $e(number_format((float)$item["unit_price"], 2)) ?> DT = <?= $e(number_format((float)$item["line_total"], 2)) ?> DT</li>
                <?php endforeach; ?>
            </ul>
            <?php if (!empty($nextStatuses[$order["status"]])): ?>
                <form method="post" action="index.php?action=orderStatus" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$order["order_id"] ?>">
                    <label for="status-<?= (int)$order["order_id"] ?>">Update status</label>
                    <select id="status-<?= (int)$order["order_id"] ?>" name="status" data-rules="required">
                        <?php foreach ($nextStatuses[$order["status"]] as $status): ?>
                            <option value="<?= $e($status) ?>"><?= $e(ucfirst($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Save status</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <?= $pager->links() ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
