<?php
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
$n = static fn($v, $d = 0) => number_format((float)$v, $d, ".", ",");
$t = $stats["totals"];
$maxTypeTrees = max(1, ...array_merge([1], array_column($stats["types"], "trees")));
$maxRegionTrees = max(1, ...array_merge([1], array_column($stats["regions"], "trees")));
$maxBucketTrees = max(1, ...array_merge([1], array_column($stats["ageBuckets"], "trees")));
$maxYearTrees = max(1, ...array_merge([1], array_column($stats["years"], "trees")));
$mapPoints = [];
foreach ($stats["farms"] as $f) {
    if ($f["lat"] !== null && $f["lat"] !== "" && $f["lng"] !== null && $f["lng"] !== "") {
        $mapPoints[] = ["name" => $f["name"], "lat" => (float)$f["lat"], "lng" => (float)$f["lng"], "trees" => $f["trees"], "types" => $f["typeCount"], "region" => $f["region"]];
    }
}
$year = $stats["currentYear"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trees Statistics - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
    <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container ts-page">
    <p><a href="index.php?action=home">← Dashboard</a></p>
    <div class="dashboard-heading">
        <div>
            <h2>Trees Statistics</h2>
            <p>Everything recorded about trees across all farms, as of <?= $e(date("j M Y")) ?>.</p>
        </div>
        <div class="farm-actions">
            <?php if ($t["records"] > 0): ?><a class="primary-action" href="index.php?action=treeStats&amp;export=csv">Download CSV</a><?php endif; ?>
        </div>
    </div>

<?php if (!$treesTableAvailable): ?>
    <div class="error" role="status">Tree records are not set up in the database yet. Apply <code>database/schema.sql</code>.</div>
<?php elseif ($t["records"] === 0): ?>
    <div class="empty-state"><h3>No trees recorded yet</h3><p>Statistics appear here once farmers add tree types to their farms.</p></div>
<?php else: ?>

    <section class="admin-stats" aria-label="Tree totals">
        <div class="admin-stat-card" data-static><h3><?= $n($t["trees"]) ?></h3><p>Trees in total</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["types"]) ?></h3><p>Tree types</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["farms"]) ?></h3><p>Farms with trees<?= $t["farmsWithoutTrees"] > 0 ? " (" . (int)$t["farmsWithoutTrees"] . " without)" : "" ?></p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["regions"]) ?></h3><p>States / governorates</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["avgAge"], 1) ?></h3><p>Average age (years)</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["oldestAge"]) ?></h3><p>Oldest planting (<?= (int)$t["minYear"] ?>)</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["area"], 1) ?></h3><p>Hectares planted</p></div>
        <div class="admin-stat-card" data-static><h3><?= $n($t["density"], 1) ?></h3><p>Trees per hectare</p></div>
    </section>

    <!-- TREE TYPES -->
    <section class="ts-section">
        <h2>Tree types</h2>
        <p class="ts-note">Spelling and capitalisation are merged (e.g. “olive” and “Olive”). Age is weighted by number of trees.</p>
        <div class="users-table-container"><table class="users-table ts-table">
            <thead><tr><th>Tree type</th><th>Share of trees</th><th class="num">Trees</th><th class="num">Farms</th><th class="num">States</th><th class="num">Area (ha)</th><th class="num">Avg age</th><th class="num">Planted</th></tr></thead>
            <tbody data-paginate>
            <?php foreach ($stats["types"] as $row): $share = $t["trees"] > 0 ? $row["trees"] / $t["trees"] * 100 : 0; ?>
                <tr>
                    <td><strong><?= $e($row["label"]) ?></strong></td>
                    <td><div class="ts-bar" title="<?= $e($row["label"] . ": " . $n($row["trees"]) . " trees (" . $n($share, 1) . "%)") ?>"><span style="width:<?= round($row["trees"] / $maxTypeTrees * 100, 1) ?>%"></span><em><?= $n($share, 1) ?>%</em></div></td>
                    <td class="num"><?= $n($row["trees"]) ?></td>
                    <td class="num"><?= (int)$row["farmCount"] ?></td>
                    <td class="num"><?= count($row["regions"]) ?></td>
                    <td class="num"><?= $n($row["area"], 2) ?></td>
                    <td class="num"><?= $n($row["avgAge"], 1) ?> y</td>
                    <td class="num"><?= (int)$row["minYear"] === (int)$row["maxYear"] ? (int)$row["minYear"] : (int)$row["minYear"] . "–" . (int)$row["maxYear"] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <!-- LOCATIONS -->
    <section class="ts-section">
        <h2>Locations — states / governorates</h2>
        <p class="ts-note"><?= (int)$t["repeatedRegions"] ?> of <?= (int)$t["regions"] ?> states appear on more than one farm (marked <span class="ts-badge">repeated</span>). The state is read from each farm’s location text.</p>
        <div class="users-table-container"><table class="users-table ts-table">
            <thead><tr><th>State / governorate</th><th>Share of trees</th><th class="num">Trees</th><th class="num">Farms</th><th class="num">Tree types</th><th class="num">Area (ha)</th><th class="num">Avg age</th></tr></thead>
            <tbody data-paginate>
            <?php foreach ($stats["regions"] as $row): $share = $t["trees"] > 0 ? $row["trees"] / $t["trees"] * 100 : 0; ?>
                <tr>
                    <td><strong><?= $e($row["label"]) ?></strong> <?= $row["repeated"] ? '<span class="ts-badge">repeated ×' . (int)$row["farmCount"] . '</span>' : "" ?></td>
                    <td><div class="ts-bar" title="<?= $e($row["label"] . ": " . $n($row["trees"]) . " trees (" . $n($share, 1) . "%)") ?>"><span style="width:<?= round($row["trees"] / $maxRegionTrees * 100, 1) ?>%"></span><em><?= $n($share, 1) ?>%</em></div></td>
                    <td class="num"><?= $n($row["trees"]) ?></td>
                    <td class="num"><?= (int)$row["farmCount"] ?></td>
                    <td class="num"><?= (int)$row["typeCount"] ?></td>
                    <td class="num"><?= $n($row["area"], 2) ?></td>
                    <td class="num"><?= $n($row["avgAge"], 1) ?> y</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <?php if ($stats["repeatedLocations"]): ?>
        <h3 class="ts-sub">Most repeated exact locations</h3>
        <ul class="ts-chips" data-paginate>
            <?php foreach ($stats["repeatedLocations"] as $l): ?>
                <li title="<?= $e($l["label"]) ?>"><strong><?= (int)$l["farmCount"] ?> farms</strong> <?= $e(mb_strimwidth($l["label"], 0, 48, "…", "UTF-8")) ?> <small><?= $n($l["trees"]) ?> trees</small></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <h3 class="ts-sub">Farm map</h3>
        <div class="map-canvas ts-map" id="ts-map" data-points="<?= $e(json_encode($mapPoints, JSON_UNESCAPED_UNICODE)) ?>" aria-label="Map of farms with trees"></div>
        <p class="ts-note"><?= count($mapPoints) ?> of <?= (int)$t["farms"] ?> farms have a map point. To add one, edit the farm and place its pin.</p>
    </section>

    <!-- AGE -->
    <section class="ts-section">
        <h2>Age of the trees</h2>
        <div class="ts-two">
            <div>
                <h3 class="ts-sub">By age group</h3>
                <?php foreach ($stats["ageBuckets"] as $b): $share = $t["trees"] > 0 ? $b["trees"] / $t["trees"] * 100 : 0; ?>
                    <div class="ts-row" title="<?= $e($b["label"] . ": " . $n($b["trees"]) . " trees in " . (int)$b["records"] . " records") ?>">
                        <span class="ts-row-label"><?= $e($b["label"]) ?></span>
                        <div class="ts-bar"><span style="width:<?= round($b["trees"] / $maxBucketTrees * 100, 1) ?>%"></span></div>
                        <span class="ts-row-value"><?= $n($b["trees"]) ?> <small>(<?= $n($share, 1) ?>%)</small></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div>
                <h3 class="ts-sub">Trees planted per year</h3>
                <div class="ts-columns" role="img" aria-label="Trees planted per year">
                    <?php foreach ($stats["years"] as $y): ?>
                        <div class="ts-col" title="<?= (int)$y["year"] ?>: <?= $n($y["trees"]) ?> trees planted (age <?= max(0, $year - (int)$y["year"]) ?>)">
                            <span style="height:<?= max(2, round($y["trees"] / $maxYearTrees * 100, 1)) ?>%"></span>
                            <small><?= (int)$y["year"] ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="ts-note">Hover a column for its exact figures. Oldest: <?= (int)$t["minYear"] ?> · Newest: <?= (int)$t["maxYear"] ?>.</p>
            </div>
        </div>
    </section>

    <!-- TOP FARMS -->
    <section class="ts-section">
        <h2>Farms with the most trees</h2>
        <div class="users-table-container"><table class="users-table ts-table">
            <thead><tr><th>Farm</th><th>Owner</th><th>State</th><th class="num">Trees</th><th class="num">Types</th><th class="num">Area (ha)</th><th class="num">Avg age</th></tr></thead>
            <tbody data-paginate>
            <?php foreach ($stats["farms"] as $f): ?>
                <tr>
                    <td><a href="index.php?action=adminFarmTrees&amp;user_id=<?= (int)$f["user_id"] ?>&amp;farm_id=<?= (int)$f["farm_id"] ?>"><?= $e($f["name"]) ?></a></td>
                    <td data-no-translate><?= $e($f["owner"]) ?></td>
                    <td><?= $e($f["region"]) ?></td>
                    <td class="num"><?= $n($f["trees"]) ?></td>
                    <td class="num"><?= (int)$f["typeCount"] ?></td>
                    <td class="num"><?= $n($f["area"], 2) ?></td>
                    <td class="num"><?= $n($f["avgAge"], 1) ?> y</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <!-- ALL RECORDS -->
    <section class="ts-section">
        <h2>All tree records <small>(<?= (int)$t["records"] ?>)</small></h2>
        <div class="ts-tools">
            <input type="search" id="ts-filter" placeholder="Filter by type, farm, owner or state…" aria-label="Filter tree records">
            <span id="ts-count" class="ts-note"></span>
        </div>
        <div class="users-table-container"><table class="users-table ts-table" id="ts-records">
            <thead><tr>
                <th data-sort="text">Tree type</th><th data-sort="text">Farm</th><th data-sort="text">Owner</th><th data-sort="text">State</th>
                <th data-sort="num" class="num">Qty</th><th data-sort="num" class="num">Area (ha)</th><th data-sort="num" class="num">Planted</th><th data-sort="num" class="num">Age</th>
            </tr></thead>
            <tbody data-paginate>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $e($r["tree_type"]) ?></td>
                    <td data-no-translate><?= $e($r["farm_name"]) ?></td>
                    <td data-no-translate><?= $e($r["owner_name"]) ?></td>
                    <td title="<?= $e($r["location"]) ?>"><?= $e(TreeStats::region((string)$r["location"])) ?></td>
                    <td class="num"><?= (int)$r["quantity"] ?></td>
                    <td class="num"><?= $n($r["area_size"], 2) ?></td>
                    <td class="num"><?= (int)$r["planting_year"] ?></td>
                    <td class="num"><?= max(0, $year - (int)$r["planting_year"]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
</main>
<script src="assets/vendor/leaflet/leaflet.js?v=<?= filemtime(__DIR__ . "/../../assets/vendor/leaflet/leaflet.js") ?>" defer></script>
<script src="assets/js/pager.js?v=<?= filemtime(__DIR__ . "/../../assets/js/pager.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/tree-stats.js?v=<?= filemtime(__DIR__ . "/../../assets/js/tree-stats.js") ?>" defer></script>
</body>
</html>
