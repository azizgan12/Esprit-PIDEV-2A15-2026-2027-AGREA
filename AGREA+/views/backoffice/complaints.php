<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complaint Management - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Complaint Management</h2><p>Review member messages, provide a response, and update the status.</p></div>
        <span class="role-badge">Administrator</span>
    </div>
    <?php if ($flash): ?><div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= htmlspecialchars($flash[1], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

    <?php if (!$items): ?>
        <div class="empty-state"><h3>No complaints received</h3><p>New member complaints will appear here.</p></div>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
            <article class="farm-card complaint-card">
                <div class="dashboard-heading">
                    <div>
                        <h3><?= htmlspecialchars($item["subject"], ENT_QUOTES, "UTF-8") ?></h3>
                        <p><?= htmlspecialchars($item["user_name"], ENT_QUOTES, "UTF-8") ?> · <?= htmlspecialchars($item["user_mail"], ENT_QUOTES, "UTF-8") ?> · <?= htmlspecialchars($item["created_at"], ENT_QUOTES, "UTF-8") ?></p>
                    </div>
                    <span class="role-badge"><?= htmlspecialchars(ucfirst(str_replace("_", " ", $item["status"])), ENT_QUOTES, "UTF-8") ?></span>
                </div>
                <p><strong><?= htmlspecialchars(ucfirst($item["category"]), ENT_QUOTES, "UTF-8") ?>:</strong><br><?= nl2br(htmlspecialchars($item["message"], ENT_QUOTES, "UTF-8")) ?></p>
                <form method="post" action="<?= htmlspecialchars(Paginator::keep("adminComplaints"), ENT_QUOTES, "UTF-8") ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="complaint_id" value="<?= (int)$item["complaint_id"] ?>">
                    <label for="status-<?= (int)$item["complaint_id"] ?>">Status</label>
                    <select id="status-<?= (int)$item["complaint_id"] ?>" name="status">
                        <?php foreach (["open" => "Open", "in_progress" => "In progress", "resolved" => "Resolved"] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= $item["status"] === $value ? "selected" : "" ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="reply-<?= (int)$item["complaint_id"] ?>">Response</label>
                    <textarea id="reply-<?= (int)$item["complaint_id"] ?>" name="admin_reply" rows="3" data-rules="maxlen:5000"><?= htmlspecialchars($item["admin_reply"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
                    <button type="submit" class="primary-action">Save response and status</button>
                </form>
            </article>
        <?php endforeach; ?>
        <?= $pager->links() ?>
        <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
