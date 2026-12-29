<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Platform Reports</h2><p>Current platform totals and activity for the selected period.</p></div>
        <span class="role-badge">Administrator</span>
    </div>

    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

    <section class="dashboard-section">
        <form class="report-filter" method="get" action="index.php" novalidate>
            <input type="hidden" name="action" value="adminReports">
            <label for="start">From</label>
            <input id="start" type="date" name="start" value="<?= htmlspecialchars($start, ENT_QUOTES, "UTF-8") ?>" data-rules="required">
            <label for="end">To</label>
            <input id="end" type="date" name="end" value="<?= htmlspecialchars($end, ENT_QUOTES, "UTF-8") ?>" data-rules="required|after:start">
            <button type="submit" class="primary-action">Apply dates</button>
            <a class="primary-action" href="index.php?action=adminReports&amp;start=<?= urlencode($start) ?>&amp;end=<?= urlencode($end) ?>&amp;export=csv">Download CSV</a>
        </form>
    </section>

    <section class="dashboard-section">
        <h2>Platform totals</h2>
        <div class="admin-stats">
            <?php foreach ($totals as $label => $count): ?>
                <div class="admin-stat-card"><h3><?= (int)$count ?></h3><p><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></p></div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Activity from <?= htmlspecialchars($start, ENT_QUOTES, "UTF-8") ?> to <?= htmlspecialchars($end, ENT_QUOTES, "UTF-8") ?></h2>
        <div class="table-scroll">
            <table class="moderation-table">
                <thead><tr><th>Activity</th><th>Count</th></tr></thead>
                <tbody>
                <?php foreach ($activity as $label => $count): ?>
                    <tr><td><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></td><td><?= (int)$count ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p>Farm and tree totals are lifetime totals because those existing records do not store creation dates.</p>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
