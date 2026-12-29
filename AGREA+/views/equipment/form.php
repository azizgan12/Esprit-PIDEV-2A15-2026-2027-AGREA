<?php
$isEdit = !empty($item["equipment_id"]);
$categories = EquipmentController::CATEGORIES;
$conditions = EquipmentController::CONDITIONS;
$preview = $item["image_path"] ?? "";
$currentCategory = (string)($item["category"] ?? "other");
$currentCondition = (string)($item["condition_status"] ?? "used");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? "Edit equipment" : "Add equipment" ?> - AGREA</title>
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
    <p><a href="index.php?action=equipment">← Equipment catalogue</a></p>

    <div class="dashboard-heading eq-heading">
        <div>
            <span class="home-eyebrow"><?= $isEdit ? "UPDATE" : "NEW ITEM" ?></span>
            <h2><?= $isEdit ? "Edit this equipment" : "Publish a piece of equipment" ?></h2>
            <p>Accurate quantity and condition save everyone a phone call.</p>
        </div>
    </div>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>

    <form class="eq-form" method="post" enctype="multipart/form-data"
          action="index.php?action=equipmentSave<?= $isEdit ? "&amp;id=" . (int)$item["equipment_id"] : "" ?>" novalidate>
        <?= csrf_field() ?>

        <div class="eq-form-media">
            <label class="pd-dropzone" for="photo">
                <?php if ($preview !== ""): ?>
                    <img id="eq-preview" src="<?= htmlspecialchars($preview, ENT_QUOTES, "UTF-8") ?>" alt="">
                <?php else: ?>
                    <img id="eq-preview" alt="" hidden>
                <?php endif; ?>
                <span class="pd-dropzone-placeholder" id="eq-placeholder" <?= $preview !== "" ? 'hidden' : "" ?>>
                    <strong>Add a photo</strong>
                    <small>Optional · JPG, PNG or WEBP · 4 MB max</small>
                </span>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview="eq-preview" data-rules="filemb:4">
            </label>
        </div>

        <div class="eq-form-fields">
            <label for="name">Name *</label>
            <input id="name" name="name"
                   value="<?= htmlspecialchars((string)($item["name"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                   placeholder="Massey Ferguson 240" data-rules="required|maxlen:120">

            <div class="eq-form-row">
                <div>
                    <label for="category">Category *</label>
                    <select id="category" name="category" data-rules="required">
                        <?php foreach ($categories as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" <?= $currentCategory === $key ? "selected" : "" ?>>
                                <?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="condition_status">Condition *</label>
                    <select id="condition_status" name="condition_status" data-rules="required">
                        <?php foreach ($conditions as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" <?= $currentCondition === $key ? "selected" : "" ?>>
                                <?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="eq-form-row">
                <div>
                    <label for="brand">Brand</label>
                    <input id="brand" name="brand"
                           value="<?= htmlspecialchars((string)($item["brand"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="maxlen:80">
                </div>
                <div>
                    <label for="quantity">Quantity *</label>
                    <input id="quantity" name="quantity" type="text" inputmode="decimal"
                           value="<?= htmlspecialchars((string)($item["quantity"] ?? 1), ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|int|min:1|max:9999">
                </div>
            </div>

            <div class="eq-form-row">
                <div>
                    <label for="price">Price (DT)</label>
                    <input id="price" name="price" type="text" inputmode="decimal" placeholder="Optional"
                           value="<?= ($item["price"] ?? null) !== null && ($item["price"] ?? "") !== "" ? htmlspecialchars((string)$item["price"], ENT_QUOTES, "UTF-8") : "" ?>" data-rules="number|min:0">
                </div>
            </div>

            <?php
            $farm = [
                "location" => (string)($item["location"] ?? ""),
                "latitude" => (string)($item["latitude"] ?? ""),
                "longitude" => (string)($item["longitude"] ?? ""),
            ];
            $pickerRequired = false;
            $pickerWhat = "equipment";
            require __DIR__ . "/../shared/location_picker.php";
            ?>

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"
                      placeholder="Year, hours of use, what is included…" data-rules="maxlen:2000"><?= htmlspecialchars((string)($item["description"] ?? ""), ENT_QUOTES, "UTF-8") ?></textarea>

            <label class="eq-check">
                <input type="checkbox" name="available" value="1" <?= (int)($item["available"] ?? 1) === 1 ? "checked" : "" ?>>
                <span>Available for other members</span>
            </label>

            <button type="submit"><?= $isEdit ? "Save changes" : "Publish equipment" ?></button>
        </div>
    </form>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
