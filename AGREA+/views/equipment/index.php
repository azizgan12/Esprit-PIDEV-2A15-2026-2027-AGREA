<?php
$categories = EquipmentController::CATEGORIES;
$conditions = EquipmentController::CONDITIONS;
$activeCategory = (string)($_GET["category"] ?? "");
$search = (string)($_GET["q"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Equipment - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">

    <div class="dashboard-heading eq-heading">
        <div>
            <span class="home-eyebrow">EQUIPMENT</span>
            <h2>The farm equipment catalogue</h2>
            <p>Everything the AGREA community owns: tractors, irrigation kits, sprayers and hand tools, with condition, quantity and price.</p>
        </div>
        <div class="farm-actions">
            <a class="primary-action" href="index.php?action=equipmentSave">Add equipment</a>
        </div>
    </div>

    <section class="eq-toolbar" aria-label="Filter the catalogue">
        <div class="eq-filters">
            <a class="eq-filter<?= $activeCategory === "" ? " active" : "" ?>" href="index.php?action=equipment">All</a>
            <?php foreach ($categories as $key => $label): ?>
                <a class="eq-filter<?= $activeCategory === $key ? " active" : "" ?>"
                   href="index.php?action=equipment&amp;category=<?= urlencode($key) ?>"><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></a>
            <?php endforeach; ?>
        </div>
        <form class="eq-search" method="get" action="index.php" novalidate>
            <input type="hidden" name="action" value="equipment">
            <?php if ($activeCategory !== ""): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($activeCategory, ENT_QUOTES, "UTF-8") ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Search name, brand…">
            <button type="submit">Search</button>
        </form>
    </section>

    <p class="eq-count">
        <?= $pager->total ?> item<?= $pager->total === 1 ? "" : "s" ?>
        <?= $mine > 0 ? "· " . (int)$mine . " published by you" : "" ?>
    </p>

    <?php if (!$items): ?>
        <div class="empty-state">
            <h3>Nothing in the catalogue yet</h3>
            <p>Add your first machine or tool so other members can see what is available on your farm.</p>
            <a class="primary-action" href="index.php?action=equipmentSave">Add equipment</a>
        </div>
    <?php else: ?>
        <section class="eq-grid" aria-label="Equipment">
            <?php foreach ($items as $item): ?>
                <?php $isOwner = (int)$item["user_id"] === (int)$_SESSION["user_id"]; ?>
                <article class="eq-card<?= $isOwner ? " eq-card-mine" : "" ?>">
                    <a class="eq-card-media" href="index.php?action=equipmentItem&amp;id=<?= (int)$item["equipment_id"] ?>">
                        <?php if (!empty($item["image_path"])): ?>
                            <img src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="eq-card-placeholder" aria-hidden="true">🚜</span>
                        <?php endif; ?>
                        <?php if (!(int)$item["available"]): ?>
                            <span class="eq-badge eq-badge-off">Unavailable</span>
                        <?php endif; ?>
                        <?php if ($isOwner): ?>
                            <span class="eq-badge eq-badge-own">Yours</span>
                        <?php endif; ?>
                    </a>
                    <div class="eq-card-body">
                        <span class="eq-card-category"><?= htmlspecialchars(EquipmentController::categoryLabel($item["category"]), ENT_QUOTES, "UTF-8") ?></span>
                        <h3><a href="index.php?action=equipmentItem&amp;id=<?= (int)$item["equipment_id"] ?>"><?= htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8") ?></a></h3>
                        <p class="eq-card-brand"><?= htmlspecialchars($item["brand"] !== "" ? $item["brand"] : "No brand given", ENT_QUOTES, "UTF-8") ?></p>
                        <div class="eq-card-meta">
                            <span class="eq-chip eq-chip-<?= htmlspecialchars($item["condition_status"], ENT_QUOTES, "UTF-8") ?>">
                                <?= htmlspecialchars(EquipmentController::conditionLabel($item["condition_status"]), ENT_QUOTES, "UTF-8") ?>
                            </span>
                            <span class="eq-qty">× <?= (int)$item["quantity"] ?></span>
                            <?php if ($item["price"] !== null): ?>
                                <span class="eq-price"><?= htmlspecialchars(number_format((float)$item["price"], 2), ENT_QUOTES, "UTF-8") ?> DT</span>
                            <?php endif; ?>
                        </div>
                        <p class="eq-owner">by <?= htmlspecialchars($item["owner_name"], ENT_QUOTES, "UTF-8") ?></p>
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
