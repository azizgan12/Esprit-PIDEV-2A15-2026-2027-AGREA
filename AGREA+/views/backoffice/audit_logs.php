<?php
$e = function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$actionLabels = [
    "platform_settings_updated" => "Platform settings updated",
    "training_completion_approved" => "Training completion approved",
    "training_completion_declined" => "Training completion declined",
    "order_status_updated" => "Order status updated",
];
$entityLabels = [
    "platform_settings" => "Platform settings",
    "training_enrollment" => "Training enrollment",
    "commerce_order" => "Order",
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrator Activity - AGREA</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <header class="dashboard-heading">
        <div>
            <h2>Administrator Activity</h2>
            <p>Recent changes to platform settings, farmer training decisions, and order status updates.</p>
        </div>
    </header>

    <?php if (!$logs): ?>
        <section class="empty-state"><h3>No administrator activity yet</h3></section>
    <?php endif; ?>

    <?php foreach ($logs as $log): ?>
        <?php
        $decodedDetails = json_decode((string)$log["details_json"], true);
        $detailsText = json_last_error() === JSON_ERROR_NONE
            ? json_encode($decodedDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : (string)$log["details_json"];
        ?>
        <section class="dashboard-section">
            <header class="dashboard-heading">
                <div>
                    <h3><?= $e($actionLabels[$log["action"]] ?? $log["action"]) ?></h3>
                    <p><?= $e($log["actor_name"]) ?> · <?= $e($log["created_at"]) ?></p>
                </div>
                <span class="role-badge">
                    <span><?= $e($entityLabels[$log["entity_type"]] ?? $log["entity_type"]) ?></span>
                    <?php if ($log["entity_id"] !== null): ?><span>#<?= (int)$log["entity_id"] ?></span><?php endif; ?>
                </span>
            </header>
            <?php if ($detailsText !== ""): ?>
                <details>
                    <summary>Details</summary>
                    <pre class="audit-details" data-no-translate><?= $e($detailsText) ?></pre>
                </details>
            <?php endif; ?>
            <?php if (!empty($log["ip_address"])): ?>
                <p>Source IP: <code><?= $e($log["ip_address"]) ?></code></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <?= $pager->links() ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
