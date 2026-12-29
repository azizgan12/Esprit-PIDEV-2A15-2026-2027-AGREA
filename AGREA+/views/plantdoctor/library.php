<?php
/**
 * Plant library — browse the diagnoses the Plant Doctor knows, with a live
 * search box and a filter by type (fungal / pest / nutrient / ...).
 */
$severityLabels = ["low" => "Low", "medium" => "Medium", "high" => "High"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plant library - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container pd-app">

    <header class="pd-app-head">
        <div>
            <p class="pd-app-eyebrow">Plant Doctor</p>
            <h1 class="pd-app-title">Plant library.</h1>
            <p class="pd-app-sub"><?= count($library) ?> common problems and pests, with the first steps to take. Search by plant or symptom, or filter by type.</p>
        </div>
        <div class="pd-app-actions">
            <a class="pd-btn-ghost" href="index.php?action=plantDoctor">Back to the doctor</a>
            <a class="pd-btn-dark" href="index.php?action=plantDoctor&amp;new=1">Send a photo</a>
        </div>
    </header>

    <section class="pd-lib-bar">
        <label class="pd-lib-search">
            <span class="pd-lib-search-icon" aria-hidden="true">&#128269;</span>
            <input type="search" id="pd-lib-search" placeholder="Search a plant, a symptom or a problem..." autocomplete="off">
        </label>
        <div class="pd-lib-types" role="group" aria-label="Filter by type">
            <button type="button" class="pd-lib-type is-active" data-type="">All</button>
            <?php foreach ($types as $type): ?>
                <button type="button" class="pd-lib-type" data-type="<?= htmlspecialchars($type, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($type, ENT_QUOTES, "UTF-8") ?></button>
            <?php endforeach; ?>
        </div>
    </section>

    <p class="pd-lib-count" id="pd-lib-count">Showing all <?= count($library) ?> entries</p>

    <section class="pd-lib-grid" id="pd-lib-grid" data-paginate>
        <?php foreach ($library as $entry): ?>
            <?php
            $search = strtolower($entry["disease"] . " " . $entry["crop"] . " " . $entry["type"] . " " . $entry["summary"]);
            ?>
            <article class="pd-lib-card"
                     data-type="<?= htmlspecialchars($entry["type"], ENT_QUOTES, "UTF-8") ?>"
                     data-search="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>">
                <div class="pd-lib-card-top">
                    <span class="pd-chip pd-lib-chip"><?= htmlspecialchars($entry["type"], ENT_QUOTES, "UTF-8") ?></span>
                    <span class="pd-chip pd-chip-<?= htmlspecialchars($entry["severity"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($severityLabels[$entry["severity"]] ?? $entry["severity"], ENT_QUOTES, "UTF-8") ?></span>
                </div>
                <h2 class="pd-lib-name"><?= htmlspecialchars($entry["disease"], ENT_QUOTES, "UTF-8") ?></h2>
                <p class="pd-lib-crop"><?= htmlspecialchars($entry["crop"], ENT_QUOTES, "UTF-8") ?></p>
                <p class="pd-lib-summary"><?= htmlspecialchars($entry["summary"], ENT_QUOTES, "UTF-8") ?></p>
                <details class="pd-lib-more">
                    <summary>Treatment &amp; prevention</summary>
                    <p><strong>Treatment.</strong> <?= htmlspecialchars($entry["treatment"], ENT_QUOTES, "UTF-8") ?></p>
                    <p><strong>Prevention.</strong> <?= htmlspecialchars($entry["prevention"], ENT_QUOTES, "UTF-8") ?></p>
                </details>
            </article>
        <?php endforeach; ?>
    </section>

    <p class="pd-lib-empty" id="pd-lib-empty" hidden>No entry matches that search. Try a plant name or a symptom such as "yellow leaves".</p>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/pager.js?v=<?= filemtime(__DIR__ . "/../../assets/js/pager.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
