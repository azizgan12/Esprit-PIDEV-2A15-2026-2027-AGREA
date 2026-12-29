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
    <title>Checkout - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading"><div><h2>Delivery and payment</h2><p>Order total: <?= $e($total) ?> DT</p></div></header>
    <?php if ($error !== ""): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <section class="dashboard-section">
        <form method="post" action="index.php?action=checkout" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="expected_total" value="<?= $e($values["expected_total"]) ?>">
            <label for="delivery_address">Delivery address</label>
            <textarea id="delivery_address" name="delivery_address" data-rules="required|maxlen:500"><?= $e($values["delivery_address"]) ?></textarea>
            <p>Optional coordinates can be obtained from the map app of your choice. No Maps API key is needed.</p>
            <label for="delivery_lat">Latitude</label>
            <input id="delivery_lat" name="delivery_lat" type="text" inputmode="decimal" value="<?= $e($values["delivery_lat"]) ?>" data-rules="number|min:-90|max:90">
            <label for="delivery_lng">Longitude</label>
            <input id="delivery_lng" name="delivery_lng" type="text" inputmode="decimal" value="<?= $e($values["delivery_lng"]) ?>" data-rules="number|min:-180|max:180">
            <fieldset>
                <legend>Payment method</legend>
                <label><input type="radio" name="payment_method" value="cod" <?= $values["payment_method"] === "cod" ? "checked" : "" ?>> Cash on delivery</label>
                <label><input type="radio" name="payment_method" value="flouci" <?= $values["payment_method"] === "flouci" ? "checked" : "" ?>> Flouci online card (Visa/Mastercard)</label>
                <p>Flouci checkout is unavailable until secure merchant integration is configured. Selecting it will not place an order or charge a card.</p>
            </fieldset>
            <button type="submit" class="primary-action">Submit order</button>
        </form>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
