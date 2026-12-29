<?php
$available = (int)$item["available"] === 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8") ?> - Equipment - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require_once __DIR__ . "/../../config/icons.php"; ?>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <?php if (!empty($notifyFlash)): ?><p class="agr-notify-flash" role="status"><?= htmlspecialchars($notifyFlash, ENT_QUOTES, "UTF-8") ?></p><?php endif; ?>
    <p><a href="index.php?action=equipment">← Equipment catalogue</a></p>

    <div class="eq-detail">
        <figure class="eq-detail-media">
            <?php if (!empty($item["image_path"])): ?>
                <img src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8") ?>">
            <?php else: ?>
                <span class="eq-detail-placeholder" aria-hidden="true">🚜</span>
            <?php endif; ?>
        </figure>

        <section class="eq-detail-body">
            <span class="home-eyebrow"><?= htmlspecialchars(EquipmentController::categoryLabel($item["category"]), ENT_QUOTES, "UTF-8") ?></span>
            <h2><?= htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8") ?></h2>
            <p class="eq-detail-brand"><?= htmlspecialchars($item["brand"] !== "" ? $item["brand"] : "No brand given", ENT_QUOTES, "UTF-8") ?> · by <strong><?= htmlspecialchars($item["owner_name"], ENT_QUOTES, "UTF-8") ?></strong><?php $ownerBadge = EquipmentController::ownerBadge($item); if ($ownerBadge !== ""): ?> <span class="eq-owner-badge"><?= htmlspecialchars($ownerBadge, ENT_QUOTES, "UTF-8") ?></span><?php endif; ?></p>

            <div class="eq-detail-facts">
                <div>
                    <span>Condition</span>
                    <strong class="eq-chip eq-chip-<?= htmlspecialchars($item["condition_status"], ENT_QUOTES, "UTF-8") ?>">
                        <?= htmlspecialchars(EquipmentController::conditionLabel($item["condition_status"]), ENT_QUOTES, "UTF-8") ?>
                    </strong>
                </div>
                <div>
                    <span>Quantity</span>
                    <strong>× <?= (int)$item["quantity"] ?></strong>
                </div>
                <div>
                    <span>Price</span>
                    <strong><?= $item["price"] !== null ? htmlspecialchars(number_format((float)$item["price"], 2), ENT_QUOTES, "UTF-8") . " DT" : "—" ?></strong>
                </div>
                <div>
                    <span>Availability</span>
                    <strong class="<?= $available ? "eq-ok" : "eq-off" ?>"><?= $available ? "Available" : "Unavailable" ?></strong>
                </div>
                <div>
                    <span>Location</span>
                    <strong><?= htmlspecialchars($item["location"] !== "" ? $item["location"] : "Not given", ENT_QUOTES, "UTF-8") ?></strong>
                </div>
                <div>
                    <span>Owner</span>
                    <strong><?= htmlspecialchars($item["owner_name"], ENT_QUOTES, "UTF-8") ?></strong>
                </div>
            </div>

            <?php if (trim((string)$item["description"]) !== ""): ?>
                <div class="eq-detail-description">
                    <h3>Details</h3>
                    <p><?= nl2br(htmlspecialchars((string)$item["description"], ENT_QUOTES, "UTF-8")) ?></p>
                </div>
            <?php endif; ?>

            <?php $canMessage = (int)$item["user_id"] !== (int)$_SESSION["user_id"]; ?>
            <div class="pd-actions">
                <?php if ($isOwner): ?>
                    <a class="pd-btn-ghost" href="index.php?action=equipmentInbox">✉ Messages<?= !empty($unreadMessages) ? " · " . (int)$unreadMessages : "" ?></a>
                    <a class="primary-action" href="index.php?action=equipmentSave&amp;id=<?= (int)$item["equipment_id"] ?>">Edit</a>
                    <form class="inline-form" method="post" action="index.php?action=equipmentDelete&amp;id=<?= (int)$item["equipment_id"] ?>"
                          onsubmit="return confirm('Remove this equipment from the catalogue?')" novalidate>
                        <?= csrf_field() ?>
                        <button class="text-danger" type="submit">Delete</button>
                    </form>
                <?php endif; ?>
                <?php if ($canMessage): ?>
                    <a class="primary-action" href="index.php?action=equipmentMessage&amp;id=<?= (int)$item["equipment_id"] ?>"><?= agrea_svg_icon("message") ?> Message the owner</a>
                <?php endif; ?>
                <?php if (!$isOwner): ?>
                    <form class="agr-watch-form" method="post" action="index.php?action=watchItem">
                        <?= csrf_field() ?>
                        <input type="hidden" name="type" value="equipment">
                        <input type="hidden" name="item_id" value="<?= (int)$item["equipment_id"] ?>">
                        <input type="hidden" name="back" value="index.php?action=equipmentItem&amp;id=<?= (int)$item["equipment_id"] ?>">
                        <button class="agr-watch-btn<?= !empty($watching) ? " is-on" : "" ?>" type="submit"><?= !empty($watching) ? "You will be notified" : "Notify me when available" ?></button>
                    </form>
                <?php endif; ?>
                <a href="index.php?action=equipmentInbox">Messages</a>
                <a href="mailto:<?= htmlspecialchars($item["owner_mail"], ENT_QUOTES, "UTF-8") ?>">Contact the owner</a>
            </div>

            <p class="form-hint">Listed by <?= htmlspecialchars($item["owner_name"], ENT_QUOTES, "UTF-8") ?> on
                <?= htmlspecialchars(date("d M Y", strtotime($item["created_at"])), ENT_QUOTES, "UTF-8") ?>.
                AGREA does not handle payments or delivery.</p>
        </section>
    </div>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
