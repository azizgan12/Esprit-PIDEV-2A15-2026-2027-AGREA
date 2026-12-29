<?php
$categories = EquipmentController::CATEGORIES;
$conditions = EquipmentController::CONDITIONS;
$activeCategory = (string)($_GET["category"] ?? "");
$search = (string)($_GET["q"] ?? "");
$activeCondition = (string)($_GET["condition"] ?? "");
$availableOnly = isset($_GET["available"]) && $_GET["available"] !== "";
$minPrice = (string)($_GET["min"] ?? "");
$maxPrice = (string)($_GET["max"] ?? "");
$sort = (string)($_GET["sort"] ?? "newest");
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
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
    <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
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
            <a class="pd-btn-ghost" href="index.php?action=equipmentInbox">✉ Messages<?= !empty($unreadMessages) ? " · " . (int)$unreadMessages : "" ?></a>
            <a class="primary-action" href="index.php?action=equipmentSave">Add equipment</a>
        </div>
    </div>

    <section class="eq-toolbar" aria-label="Filter the catalogue">
        <form class="eq-filter-form" id="eq-filter-form" method="get" action="index.php" novalidate>
            <input type="hidden" name="action" value="equipment">
            <input type="hidden" name="category" value="<?= htmlspecialchars($activeCategory, ENT_QUOTES, "UTF-8") ?>">

            <div class="eq-filter-row">
                <input class="eq-search-input" type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Search name, brand, location…" autocomplete="off">
                <select class="eq-select" name="sort" aria-label="Sort">
                    <option value="newest"<?= $sort === "newest" ? " selected" : "" ?>>Newest</option>
                    <option value="price_asc"<?= $sort === "price_asc" ? " selected" : "" ?>>Price: low to high</option>
                    <option value="price_desc"<?= $sort === "price_desc" ? " selected" : "" ?>>Price: high to low</option>
                    <option value="name"<?= $sort === "name" ? " selected" : "" ?>>Name A-Z</option>
                </select>
                <button type="submit" class="eq-apply">Apply</button>
            </div>

            <div class="eq-filters" role="group" aria-label="Category">
                <button type="button" class="eq-filter<?= $activeCategory === "" ? " active" : "" ?>" data-category="">All</button>
                <?php foreach ($categories as $key => $label): ?>
                    <button type="button" class="eq-filter<?= $activeCategory === $key ? " active" : "" ?>" data-category="<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></button>
                <?php endforeach; ?>
            </div>

            <div class="eq-filter-row eq-filter-more">
                <label class="eq-field">
                    <span>Condition</span>
                    <select name="condition">
                        <option value="">Any</option>
                        <?php foreach ($conditions as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"<?= $activeCondition === $key ? " selected" : "" ?>><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="eq-field">
                    <span>Min price (DT)</span>
                    <input type="number" name="min" min="0" step="0.01" value="<?= htmlspecialchars($minPrice, ENT_QUOTES, "UTF-8") ?>" placeholder="0">
                </label>
                <label class="eq-field">
                    <span>Max price (DT)</span>
                    <input type="number" name="max" min="0" step="0.01" value="<?= htmlspecialchars($maxPrice, ENT_QUOTES, "UTF-8") ?>" placeholder="1500">
                </label>
                <label class="eq-check">
                    <input type="checkbox" name="available" value="1"<?= $availableOnly ? " checked" : "" ?>>
                    <span>Available only</span>
                </label>
                <a class="eq-reset" href="index.php?action=equipment">Reset</a>
            </div>
        </form>
    </section>

    <section class="eq-map-panel" aria-label="Equipment map">
        <div class="eq-map-tools">
            <button type="button" class="eq-near-btn" id="eq-near-btn">📍 Near me</button>
            <span class="eq-near-note" id="eq-near-note"></span>
        </div>
        <div class="eq-map-canvas" id="eq-map" role="application" aria-label="Map of the equipment"></div>
    </section>

    <div id="eq-results" aria-live="polite">
        <?php require __DIR__ . "/_results.php"; ?>
    </div>
</main>
<script src="assets/vendor/leaflet/leaflet.js" defer></script>
<script src="assets/js/equipment-map.js?v=<?= filemtime(__DIR__ . "/../../assets/js/equipment-map.js") ?>" defer></script>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
