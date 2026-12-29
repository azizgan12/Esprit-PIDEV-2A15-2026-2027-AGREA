<?php
$isEdit = !empty($scan["scan_id"]);
$preview = $scan["image_path"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? "Edit scan" : "New scan" ?> - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <p><a href="index.php?action=plantDoctor">← Plant Doctor</a></p>

    <div class="dashboard-heading pd-heading">
        <div>
            <span class="home-eyebrow"><?= $isEdit ? "UPDATE" : "NEW DIAGNOSIS" ?></span>
            <h2><?= $isEdit ? "Edit this scan" : "Add a plant photo" ?></h2>
            <p>One clear photo in daylight beats several blurry ones. The crop name and your notes help the analysis stay specific.</p>
        </div>
    </div>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>

    <form class="pd-form" method="post" enctype="multipart/form-data"
          action="index.php?action=plantScanSave<?= $isEdit ? "&amp;id=" . (int)$scan["scan_id"] : "" ?>" novalidate>
        <?= csrf_field() ?>

        <div class="pd-form-media">
            <label class="pd-dropzone" for="photo">
                <?php if ($preview !== ""): ?>
                    <img id="pd-preview" src="<?= htmlspecialchars($preview, ENT_QUOTES, "UTF-8") ?>" alt="">
                <?php else: ?>
                    <img id="pd-preview" alt="" hidden>
                <?php endif; ?>
                <span class="pd-dropzone-placeholder" id="pd-placeholder" <?= $preview !== "" ? 'hidden' : "" ?>>
                    <strong>Choose a photo</strong>
                    <small>JPG, PNG or WEBP · 4 MB max</small>
                </span>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview="pd-preview" data-rules="<?= $isEdit ? "" : "required|" ?>|filemb:4">
            </label>
            <p class="form-hint">
                <?= $isEdit ? "Pick a new photo only if you want to replace the current one." : "The photo is stored on this server and sent to the configured AI service for analysis." ?>
            </p>
        </div>

        <div class="pd-form-fields">
            <label for="crop">Crop or plant</label>
            <input id="crop" name="crop" placeholder="Olive, tomato, citrus…"
                   value="<?= htmlspecialchars((string)($scan["crop"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="maxlen:100">

            <label for="notes">What do you notice?</label>
            <textarea id="notes" name="notes" rows="5"
                      placeholder="Yellow spots on the older leaves since last week, mostly in the shaded row." data-rules="maxlen:1000"><?= htmlspecialchars((string)($scan["notes"] ?? ""), ENT_QUOTES, "UTF-8") ?></textarea>
            <p class="form-hint">Optional, up to 1000 characters.</p>

            <button type="submit"><?= $isEdit ? "Save and analyse again" : "Analyse this photo" ?></button>
            <p class="form-hint">The analysis usually takes a few seconds. Keep this page open.</p>
        </div>
    </form>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
