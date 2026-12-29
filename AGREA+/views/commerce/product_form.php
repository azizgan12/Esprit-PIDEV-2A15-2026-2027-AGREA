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
    <title><?= $product ? "Edit product" : "Add product" ?> - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading">
        <div><h2><?= $product ? "Edit product" : "Add product" ?></h2><p>Publish fresh produce with accurate price and stock.</p></div>
        <a class="primary-action" href="index.php?action=shop">Back to shop</a>
    </header>
    <?php if ($error !== ""): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <section class="dashboard-section">
        <form method="post" action="index.php?action=productSave<?= $product ? "&amp;id=" . (int)$product["product_id"] : "" ?>" novalidate>
            <?= csrf_field() ?>
            <label for="name">Product name</label>
            <input id="name" name="name" value="<?= $e($values["name"]) ?>" data-rules="required|maxlen:160">
            <label for="category">Category</label>
            <select id="category" name="category" data-rules="required">
                <?php foreach (CommerceController::CATEGORIES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $values["category"] === $key ? "selected" : "" ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" data-rules="maxlen:4000"><?= $e($values["description"]) ?></textarea>
            <label for="price">Price (DT per unit)</label>
            <input id="price" name="price" type="text" inputmode="decimal" value="<?= $e($values["price"]) ?>" data-rules="required|number|min:0.01|max:9999999999.99">
            <label for="unit">Unit (e.g. kg, litre, piece)</label>
            <input id="unit" name="unit" value="<?= $e($values["unit"]) ?>" data-rules="required|maxlen:40">
            <label for="stock">Available stock</label>
            <input id="stock" name="stock" type="text" inputmode="decimal" value="<?= $e($values["stock"]) ?>" data-rules="required|number|int|min:0|max:1000000">
            <label><input type="checkbox" name="is_active" value="1" <?= (int)$values["is_active"] === 1 ? "checked" : "" ?>> Active listing</label>
            <button type="submit" class="primary-action">Save product</button>
        </form>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
