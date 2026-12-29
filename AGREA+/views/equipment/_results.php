<?php
/**
 * Equipment results (count + grid + pagination). Loaded directly by index.php
 * and re-served alone when the filters are refreshed with ?partial=1.
 */
require_once __DIR__ . "/../../config/icons.php";
?>
<p class="eq-count">
    <?= $pager->total ?> item<?= $pager->total === 1 ? "" : "s" ?>
    <?= $mine > 0 ? "· " . (int)$mine . " published by you" : "" ?>
</p>

<?php if (!$items): ?>
    <div class="empty-state">
        <h3>Nothing matches those filters</h3>
        <p>Try a wider price range, another category, or clear the search.</p>
        <a class="primary-action" href="index.php?action=equipment">Reset the filters</a>
    </div>
<?php else: ?>
    <section class="eq-grid" aria-label="Equipment">
        <?php foreach ($items as $item): ?>
            <?php $isOwner = (int)$item["user_id"] === (int)$_SESSION["user_id"]; ?>
            <article class="eq-card<?= $isOwner ? " eq-card-mine" : "" ?>" data-eq-lat="<?= htmlspecialchars((string)($item["latitude"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-eq-lng="<?= htmlspecialchars((string)($item["longitude"] ?? ""), ENT_QUOTES, "UTF-8") ?>">
                <a class="eq-card-media" href="index.php?action=equipmentItem&amp;id=<?= (int)$item["equipment_id"] ?>">
                    <?php if (!empty($item["image_path"])): ?>
                        <img src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="eq-card-placeholder" aria-hidden="true">🚜</span>
                    <?php endif; ?>
                    <?php if (!(int)$item["available"]): ?>
                        <span class="eq-badge eq-badge-off">Unavailable</span>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                        <span class="eq-badge eq-badge-own">Yours</span>
                    <?php endif; ?>
                </a>
                <div class="eq-card-body">
                    <span class="eq-card-category"><?= htmlspecialchars(EquipmentController::categoryLabel($item["category"]), ENT_QUOTES, "UTF-8") ?></span>
                    <h3><a href="index.php?action=equipmentItem&amp;id=<?= (int)$item["equipment_id"] ?>"><?= htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8") ?></a></h3>
                    <p class="eq-card-brand"><?= htmlspecialchars($item["brand"] !== "" ? $item["brand"] : "No brand given", ENT_QUOTES, "UTF-8") ?></p>
                    <div class="eq-card-meta">
                        <span class="eq-chip eq-chip-<?= htmlspecialchars($item["condition_status"], ENT_QUOTES, "UTF-8") ?>">
                            <?= htmlspecialchars(EquipmentController::conditionLabel($item["condition_status"]), ENT_QUOTES, "UTF-8") ?>
                        </span>
                        <span class="eq-qty">× <?= (int)$item["quantity"] ?></span>
                        <?php if ($item["price"] !== null): ?>
                            <span class="eq-price"><?= htmlspecialchars(number_format((float)$item["price"], 2), ENT_QUOTES, "UTF-8") ?> DT</span>
                        <?php endif; ?>
                    </div>
                    <p class="eq-owner">by <?= htmlspecialchars($item["owner_name"], ENT_QUOTES, "UTF-8") ?><?php $ownerBadge = EquipmentController::ownerBadge($item); if ($ownerBadge !== ""): ?> <span class="eq-owner-badge"><?= htmlspecialchars($ownerBadge, ENT_QUOTES, "UTF-8") ?></span><?php endif; ?><?= !empty($item["location"]) ? " · " . htmlspecialchars($item["location"], ENT_QUOTES, "UTF-8") : "" ?></p>
                    <?php if (!$isOwner): ?>
                        <a class="eq-msg-link" href="index.php?action=equipmentMessage&amp;id=<?= (int)$item["equipment_id"] ?>">
                            <?= agrea_svg_icon("message", "eq-msg-icon") ?> Message the owner
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
    <?= $pager->links() ?>
<?php endif; ?>
