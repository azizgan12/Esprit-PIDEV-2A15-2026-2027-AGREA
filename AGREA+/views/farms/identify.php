<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Identify a tree - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <p><a href="index.php?action=farm&amp;id=<?= (int)$farm["farm_id"] ?>">← Back to farm</a></p>
    <div class="dashboard-heading">
        <div>
            <h2>Identify a tree by its leaf</h2>
            <p data-no-translate><?= htmlspecialchars($farm["farm_name"], ENT_QUOTES, "UTF-8") ?></p>
        </div>
    </div>

    <?php if (!$configured): ?>
        <div class="error" role="status">Leaf recognition is not set up yet. Copy <code>config/ai.local.example.php</code> to <code>config/ai.local.php</code> and put your Gemini API key in it.</div>
    <?php else: ?>
        <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

        <?php if ($result): ?>
            <section class="leaf-result" aria-live="polite">
                <img src="<?= htmlspecialchars($preview, ENT_QUOTES, "UTF-8") ?>" alt="Your leaf photo">
                <div>
                <?php if (!$result["is_leaf"]): ?>
                    <h3>No leaf recognised</h3>
                    <p>Take a closer photo of one leaf on a plain background, in daylight.</p>
                <?php else: ?>
                    <h3 data-no-translate><?= htmlspecialchars($result["name"], ENT_QUOTES, "UTF-8") ?></h3>
                    <p data-no-translate><em><?= htmlspecialchars($result["scientific_name"], ENT_QUOTES, "UTF-8") ?></em></p>
                    <p><strong>Confidence:</strong> <?= (int)$result["confidence"] ?>%</p>
                    <?php if ($result["confidence"] < 60): ?><p class="leaf-warning">The AI is not sure. Check the tree yourself or try another photo.</p><?php endif; ?>
                    <p data-no-translate><?= htmlspecialchars($result["features"], ENT_QUOTES, "UTF-8") ?></p>
                    <?php if ($result["alternatives"]): ?>
                        <p><strong>It could also be:</strong>
                        <span data-no-translate><?= htmlspecialchars(implode(", ", array_map(static fn($a) => $a["name"] . " (" . $a["confidence"] . "%)", $result["alternatives"])), ENT_QUOTES, "UTF-8") ?></span></p>
                    <?php endif; ?>
                    <?php if ($alreadyRecorded): ?>
                        <p>This tree type is already recorded on this farm.</p>
                    <?php elseif ($treesTableAvailable): ?>
                        <p><a class="primary-action" href="index.php?action=saveTree&amp;farm_id=<?= (int)$farm["farm_id"] ?>&amp;add=<?= rawurlencode($result["name"]) ?>">Add to this farm</a></p>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <form class="pd-form" method="post" enctype="multipart/form-data"
              action="index.php?action=identifyTree&amp;farm_id=<?= (int)$farm["farm_id"] ?>" novalidate>
            <?= csrf_field() ?>
            <div class="pd-form-media">
                <label class="pd-dropzone" for="leaf">
                    <img id="leaf-preview" alt="" hidden>
                    <span class="pd-dropzone-placeholder">
                        <strong>Choose a leaf photo</strong>
                        <small>JPG, PNG or WEBP · 4 MB max</small>
                    </span>
                    <input id="leaf" name="leaf" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview="leaf-preview" data-rules="required|filemb:4">
                </label>
            </div>
            <div class="pd-form-fields">
                <p>For the best answer, photograph one whole leaf, flat, on a plain background, in daylight.</p>
                <p class="form-hint">The photo is sent to Google Gemini for recognition. AGREA does not keep it.</p>
                <button type="submit">Identify this tree</button>
                <p class="form-hint">This usually takes a few seconds. Keep this page open.</p>
            </div>
        </form>
    <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
