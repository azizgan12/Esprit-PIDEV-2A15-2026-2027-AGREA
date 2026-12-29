<?php
$dashboardMapFarms = [];
$weatherLocation = "Tunis, Tunisia";
$weatherLatitude = 36.8065;
$weatherLongitude = 10.1815;

foreach ($farms as $farm) {
    if (!is_numeric($farm["latitude"] ?? null) || !is_numeric($farm["longitude"] ?? null)) {
        continue;
    }

    $mapFarm = [
        "id" => (int)$farm["farm_id"],
        "name" => (string)$farm["farm_name"],
        "location" => (string)($farm["location"] ?? ""),
        "latitude" => (float)$farm["latitude"],
        "longitude" => (float)$farm["longitude"],
        "area" => (float)($farm["area_size"] ?? 0),
        "trees" => (int)($farm["tree_count"] ?? 0),
    ];
    $dashboardMapFarms[] = $mapFarm;

    if (count($dashboardMapFarms) === 1) {
        $weatherLocation = trim($mapFarm["location"]) !== "" ? $mapFarm["location"] : $mapFarm["name"];
        $weatherLatitude = $mapFarm["latitude"];
        $weatherLongitude = $mapFarm["longitude"];
    }
}

$dashboardMapJson = (string)json_encode(
    $dashboardMapFarms,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Field dashboard - <?= htmlspecialchars($siteName, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
    <?php if ($user["role"] === "farmer"): ?>
        <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container agrea-home">
    <section class="home-hero">
        <div class="home-hero-copy">
            <p class="home-season-pill"><span></span><?= htmlspecialchars(strtoupper($dashboardSeason["label"]), ENT_QUOTES, "UTF-8") ?> · TUNISIA</p>
            <h1>Welcome back, <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?>.</h1>
            <p class="home-hero-lead">Your field, your community, your next good idea — all in one place.</p>
            <div class="home-hero-actions">
                <?php if ($user["role"] === "farmer"): ?>
                    <a class="primary-action home-hero-primary" href="index.php?action=saveFarm">Add a farm <span aria-hidden="true">↗</span></a>
                <?php else: ?>
                    <a class="primary-action home-hero-primary" href="index.php?action=community">Explore the community <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
                <a class="home-hero-secondary" href="index.php?action=chatbot">Ask AGREA Assistant</a>
            </div>
        </div>
        <div class="home-hero-art" aria-hidden="true">
            <span class="home-art-stamp">AGREA<br><small>GROW WITH CARE</small></span>
            <svg viewBox="0 0 360 280" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="238" cy="112" r="44" fill="#E9B76A"/>
                <path d="M8 188C72 144 116 156 170 184C220 211 272 213 354 160" stroke="#71936B" stroke-width="2"/>
                <path d="M0 211C71 167 119 177 170 203C228 232 284 232 360 185" stroke="#557B58" stroke-width="2"/>
                <path d="M5 237C77 193 123 201 175 226C230 253 294 255 360 211" stroke="#3F6849" stroke-width="2"/>
                <path d="M178 192C184 153 184 125 179 93" stroke="#70513A" stroke-width="7" stroke-linecap="round"/>
                <path d="M181 126C148 121 132 101 136 78C162 76 181 92 181 126Z" fill="#5E875B"/>
                <path d="M182 107C187 78 205 61 231 65C232 91 212 110 182 107Z" fill="#769A69"/>
                <path d="M182 151C157 150 142 136 142 117C165 115 180 128 182 151Z" fill="#789966"/>
                <path d="M183 139C190 116 207 105 228 111C225 133 208 145 183 139Z" fill="#476F4B"/>
                <path d="M98 247C145 231 204 238 249 259" stroke="#D59B6E" stroke-width="2" stroke-linecap="round"/>
                <path d="M77 263C132 244 206 252 265 278" stroke="#D59B6E" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span class="home-art-caption">Rooted here. Growing forward.</span>
        </div>
    </section>

    <?php if (trim((string)$announcement) !== ""): ?>
        <section class="home-announcement" aria-label="AGREA update">
            <span class="home-announcement-mark" aria-hidden="true">✦</span>
            <div><strong>AGREA update</strong><p><?= nl2br(htmlspecialchars($announcement, ENT_QUOTES, "UTF-8")) ?></p></div>
        </section>
    <?php endif; ?>

    <section class="home-insight-grid" aria-label="Weather and seasonal guidance">
        <article class="home-weather-card" id="home-weather"
            data-lat="<?= htmlspecialchars((string)$weatherLatitude, ENT_QUOTES, "UTF-8") ?>"
            data-lon="<?= htmlspecialchars((string)$weatherLongitude, ENT_QUOTES, "UTF-8") ?>"
            data-location="<?= htmlspecialchars($weatherLocation, ENT_QUOTES, "UTF-8") ?>"
            data-locale="<?= htmlspecialchars($locale, ENT_QUOTES, "UTF-8") ?>">
            <div class="home-card-topline"><span>FIELD CONDITIONS</span><span class="home-live-dot">LIVE</span></div>
            <div class="home-weather-main">
                <span class="home-weather-symbol" data-weather-icon aria-hidden="true">☀</span>
                <div><strong class="home-weather-temperature" data-weather-temperature>--°</strong><span class="home-weather-description" data-weather-description>Checking the local forecast…</span></div>
            </div>
            <div class="home-weather-footer">
                <span data-weather-location><?= htmlspecialchars($weatherLocation, ENT_QUOTES, "UTF-8") ?></span>
                <span data-weather-details hidden></span>
            </div>
        </article>

        <article class="home-season-card">
            <div class="home-card-topline"><span>IN SEASON</span><span class="home-season-sun" aria-hidden="true">✳</span></div>
            <h2><?= htmlspecialchars($dashboardSeason["label"], ENT_QUOTES, "UTF-8") ?> field notes</h2>
            <p class="home-season-headline"><?= htmlspecialchars($dashboardSeason["headline"], ENT_QUOTES, "UTF-8") ?></p>
            <ul class="home-season-tasks">
                <?php foreach ($dashboardSeason["tasks"] as $task): ?>
                    <li><span aria-hidden="true"></span><?= htmlspecialchars($task, ENT_QUOTES, "UTF-8") ?></li>
                <?php endforeach; ?>
            </ul>
        </article>
    </section>

    <?php if (!empty($upcomingReminders)): ?>
        <section class="home-reminders" aria-labelledby="home-reminders-heading">
            <div class="home-section-heading">
                <div><p class="home-section-kicker">TREATMENT REMINDERS</p><h2 id="home-reminders-heading">Coming up in the field</h2></div>
                <a href="index.php?action=plantDoctor">Open Plant Doctor <span aria-hidden="true">→</span></a>
            </div>
            <div class="home-reminder-grid">
                <?php foreach ($upcomingReminders as $reminder):
                    $overdue = strtotime((string)$reminder["due_at"]) < time();
                ?>
                    <article class="home-reminder<?= $overdue ? " is-overdue" : "" ?>">
                        <span class="home-reminder-date" aria-hidden="true">
                            <strong><?= date("d", strtotime((string)$reminder["due_at"])) ?></strong>
                            <small><?= date("M", strtotime((string)$reminder["due_at"])) ?></small>
                        </span>
                        <div class="home-reminder-copy">
                            <strong><?= htmlspecialchars($reminder["title"], ENT_QUOTES, "UTF-8") ?></strong>
                            <span><?= htmlspecialchars(trim((string)$reminder["crop"]) !== "" ? $reminder["crop"] : "Plant", ENT_QUOTES, "UTF-8") ?><?= trim((string)$reminder["disease"]) !== "" ? " · " . htmlspecialchars($reminder["disease"], ENT_QUOTES, "UTF-8") : "" ?></span>
                        </div>
                        <div class="home-reminder-actions">
                            <a class="home-reminder-open" href="index.php?action=plantDoctor&amp;id=<?= (int)$reminder["scan_id"] ?>">Open</a>
                            <form method="post" action="index.php?action=plantReminderDone&amp;id=<?= (int)$reminder["reminder_id"] ?>&amp;scan=<?= (int)$reminder["scan_id"] ?>&amp;back=home" novalidate>
                                <?= csrf_field() ?>
                                <button class="home-reminder-done" type="submit" aria-label="Mark reminder done" title="Mark done">✓</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($user["role"] === "farmer"): ?>
        <section class="home-farm-section" aria-labelledby="home-farms-heading">
            <div class="home-section-heading">
                <div><p class="home-section-kicker">YOUR LAND, AT A GLANCE</p><h2 id="home-farms-heading">Farm atlas</h2></div>
                <a href="index.php?action=farms">View all farms <span aria-hidden="true">→</span></a>
            </div>
            <div class="home-farm-stats" aria-label="Farm summary">
                <div><span class="home-stat-icon" aria-hidden="true">⌂</span><span><strong><?= (int)$farmStats["count"] ?></strong><small>Farms</small></span></div>
                <div><span class="home-stat-icon" aria-hidden="true">◌</span><span><strong><?= htmlspecialchars(number_format((float)$farmStats["area"], 1, ".", " "), ENT_QUOTES, "UTF-8") ?></strong><small>Hectares</small></span></div>
                <div><span class="home-stat-icon" aria-hidden="true">♧</span><span><strong><?= (int)$farmStats["trees"] ?></strong><small>Trees recorded</small></span></div>
            </div>
            <div class="home-atlas-layout">
                <div class="home-map-wrap">
                    <div id="home-farm-map" class="home-farm-map" data-farms="<?= htmlspecialchars($dashboardMapJson, ENT_QUOTES, "UTF-8") ?>" aria-label="Interactive map of your farms"></div>
                    <span class="home-map-caption"><span></span><?= count($dashboardMapFarms) ?> mapped <?= count($dashboardMapFarms) === 1 ? "farm" : "farms" ?></span>
                    <?php if (!$dashboardMapFarms): ?>
                        <div class="home-map-empty-overlay">
                            <span aria-hidden="true">⌖</span>
                            <strong><?= $farmStats["count"] > 0 ? "Your farms are ready to map." : "Your atlas is ready to grow." ?></strong>
                            <small><?= $farmStats["count"] > 0 ? "Add a map point to a farm to place it here." : "Add a farm and its map point to get started." ?></small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="home-farm-list">
                    <div class="home-list-heading">
                        <span><?= $farms ? "YOUR LOCATIONS" : "START YOUR ATLAS" ?></span>
                        <?php if ($farms && !$dashboardMapFarms): ?>
                            <a href="index.php?action=saveFarm&amp;id=<?= (int)$farms[0]["farm_id"] ?>">Map a farm</a>
                        <?php else: ?>
                            <a href="index.php?action=saveFarm">+ Add</a>
                        <?php endif; ?>
                    </div>
                    <?php foreach (array_slice($farms, 0, 4) as $farm): ?>
                        <a class="home-farm-row" href="index.php?action=farm&amp;id=<?= (int)$farm["farm_id"] ?>">
                            <span class="home-farm-row-mark" aria-hidden="true"></span>
                            <span class="home-farm-row-copy">
                                <strong><?= htmlspecialchars($farm["farm_name"], ENT_QUOTES, "UTF-8") ?></strong>
                                <small><?= htmlspecialchars($farm["location"] ?? "Location not added", ENT_QUOTES, "UTF-8") ?></small>
                            </span>
                            <span class="home-farm-row-arrow" aria-hidden="true">↗</span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (!$farms): ?>
                        <div class="home-farm-list-empty"><strong>No farms added yet.</strong><span>Start with a name, area and location.</span></div>
                        <a class="home-farm-row home-farm-add-row" href="index.php?action=saveFarm"><span class="home-farm-row-mark" aria-hidden="true">+</span><span class="home-farm-row-copy"><strong>Add your first farm</strong><small>It will appear on your map.</small></span><span class="home-farm-row-arrow" aria-hidden="true">↗</span></a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="home-tools" aria-labelledby="workspace-tools">
        <div class="home-section-heading">
            <div><p class="home-section-kicker">GOOD THINGS GROW TOGETHER</p><h2 id="workspace-tools">Your AGREA toolkit</h2></div>
            <a href="index.php?action=community">Meet the community <span aria-hidden="true">→</span></a>
        </div>
        <div class="dashboard-grid">
            <a class="dashboard-card home-tool-card" href="index.php?action=community">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("users") ?></span>
                <span class="home-tool-number">01 / CONNECT</span>
                <span class="dashboard-card-title">Community</span>
                <span class="dashboard-card-description">Share ideas, ask questions and learn from other growers.</span>
                <span class="dashboard-card-link">Explore the feed <span aria-hidden="true">↗</span></span>
            </a>
            <a class="dashboard-card home-tool-card" href="index.php?action=plantDoctor">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("leaf") ?></span>
                <span class="home-tool-number">02 / CARE</span>
                <span class="dashboard-card-title">Plant Doctor</span>
                <span class="dashboard-card-description">Explore plant health tools and keep your reports in one place.</span>
                <span class="dashboard-card-link">Check plant health <span aria-hidden="true">↗</span></span>
            </a>
            <a class="dashboard-card home-tool-card" href="index.php?action=shop">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("cart") ?></span>
                <span class="home-tool-number">03 / TRADE</span>
                <span class="dashboard-card-title">Farm shop</span>
                <span class="dashboard-card-description">Find useful products or share what your farm has to offer.</span>
                <span class="dashboard-card-link">Visit marketplace <span aria-hidden="true">↗</span></span>
            </a>
            <a class="dashboard-card home-tool-card" href="index.php?action=equipment">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("package") ?></span>
                <span class="home-tool-number">04 / EQUIP</span>
                <span class="dashboard-card-title">Equipment</span>
                <span class="dashboard-card-description">Discover equipment listings and connect with local owners.</span>
                <span class="dashboard-card-link">Browse equipment <span aria-hidden="true">↗</span></span>
            </a>
            <a class="dashboard-card home-tool-card" href="index.php?action=training">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("cap") ?></span>
                <span class="home-tool-number">05 / LEARN</span>
                <span class="dashboard-card-title">Learning</span>
                <span class="dashboard-card-description">Build practical skills with farmer-focused training.</span>
                <span class="dashboard-card-link">Explore courses <span aria-hidden="true">↗</span></span>
            </a>
            <a class="dashboard-card home-tool-card" href="index.php?action=chatbot">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("sparkles") ?></span>
                <span class="home-tool-number">06 / DISCOVER</span>
                <span class="dashboard-card-title">AGREA Assistant</span>
                <span class="dashboard-card-description">Get a little guidance across plants, equipment and the shop.</span>
                <span class="dashboard-card-link">Ask AGREA <span aria-hidden="true">↗</span></span>
            </a>
            <?php if ($user["role"] === "farmer"): ?>
                <a class="dashboard-card home-tool-card" href="index.php?action=farms">
                    <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("sprout") ?></span>
                    <span class="home-tool-number">07 / CULTIVATE</span>
                    <span class="dashboard-card-title">Farm management</span>
                    <span class="dashboard-card-description">Keep farm locations, tree records and details organized.</span>
                    <span class="dashboard-card-link">Open farm atlas <span aria-hidden="true">↗</span></span>
                </a>
            <?php endif; ?>
            <a class="dashboard-card home-tool-card" href="index.php?action=complaints">
                <span class="dashboard-card-icon" aria-hidden="true"><?= agrea_svg_icon("message") ?></span>
                <span class="home-tool-number">08 / SUPPORT</span>
                <span class="dashboard-card-title">Support</span>
                <span class="dashboard-card-description">Contact the team and follow up on your support requests.</span>
                <span class="dashboard-card-link">Get help <span aria-hidden="true">↗</span></span>
            </a>
        </div>
    </section>
</main>
<?php if ($user["role"] === "farmer"): ?>
    <script src="assets/vendor/leaflet/leaflet.js"></script>
<?php endif; ?>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/dashboard.js?v=<?= filemtime(__DIR__ . "/../../assets/js/dashboard.js") ?>" defer></script>
</body>
</html>
