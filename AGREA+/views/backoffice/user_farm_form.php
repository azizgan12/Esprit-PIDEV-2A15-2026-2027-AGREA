<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= !empty($farm["farm_id"]) ? "Edit Farm" : "Add Farm" ?> - AGREA Admin</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="auth-container">
    <h1>AGREA</h1>
    <h2><?= !empty($farm["farm_id"]) ? "Edit Farm" : "Add Farm" ?></h2>
    <p>Farm owner: <?= htmlspecialchars($managedUser["name"], ENT_QUOTES, "UTF-8") ?></p>
    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <form method="post" action="index.php?action=adminSaveFarm&amp;user_id=<?= (int)$managedUser["user_id"] ?><?= !empty($farm["farm_id"]) ? "&amp;id=" . (int)$farm["farm_id"] : "" ?>" novalidate>
<?= csrf_field() ?>
        <label for="farm_name">Farm Name *</label>
        <input id="farm_name" name="farm_name" value="<?= htmlspecialchars($farm["farm_name"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|maxlen:100">
<?php require __DIR__ . "/../shared/location_picker.php"; ?>
        <label for="area_size">Farm Area (hectares) *</label>
        <input id="area_size" type="text" inputmode="decimal" name="area_size" value="<?= htmlspecialchars((string)($farm["area_size"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|min:0.01">
        <button type="submit">Save Farm</button>
    </form>
    <p><a href="index.php?action=adminUserFarms&amp;id=<?= (int)$managedUser["user_id"] ?>">Cancel and return to user farms</a></p>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
