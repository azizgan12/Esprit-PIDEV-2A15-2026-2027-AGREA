<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Farm Trees - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="auth-container tree-form-page">
    <h1>AGREA</h1>
    <h2>Tree Types: <?= htmlspecialchars($farm["farm_name"], ENT_QUOTES, "UTF-8") ?></h2>
    <p>Farm owner: <?= htmlspecialchars($farm["owner_name"], ENT_QUOTES, "UTF-8") ?>. Enter each different type of tree.</p>
    <?php require __DIR__ . "/../shared/tree_collection_fields.php"; ?>
    <p><a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, "UTF-8") ?>">Cancel and return to farm trees</a></p>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
