<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Support & Complaints - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Support & Complaints</h2><p>Send a message to the AGREA team and follow its status here.</p></div>
    </div>

    <?php if ($flash): ?><div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= htmlspecialchars($flash[1], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if ($settings["support_email"] !== ""): ?>
        <p>Support contact: <a href="mailto:<?= htmlspecialchars($settings["support_email"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($settings["support_email"], ENT_QUOTES, "UTF-8") ?></a></p>
    <?php endif; ?>

    <section class="dashboard-section">
        <h2>Submit a complaint</h2>
        <form method="post" action="index.php?action=complaints" novalidate>
            <?= csrf_field() ?>
            <label for="category">Category</label>
            <select id="category" name="category" data-rules="required">
                <?php foreach (["account" => "Account", "technical" => "Technical issue", "equipment" => "Equipment", "community" => "Community", "other" => "Other"] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $formValues["category"] === $value ? "selected" : "" ?>><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></option>
                <?php endforeach; ?>
            </select>
            <label for="subject">Subject</label>
            <input id="subject" name="subject" type="text" value="<?= htmlspecialchars($formValues["subject"], ENT_QUOTES, "UTF-8") ?>" data-rules="required|minlen:4|maxlen:160">
            <label for="message">Details</label>
            <textarea id="message" name="message" rows="5" data-rules="required|minlen:10|maxlen:5000"><?= htmlspecialchars($formValues["message"], ENT_QUOTES, "UTF-8") ?></textarea>
            <button type="submit" class="primary-action">Send complaint</button>
        </form>
    </section>

    <section class="dashboard-section">
        <h2>Your complaints</h2>
        <?php if (!$items): ?>
            <div class="empty-state"><h3>No complaints yet</h3><p>Messages you send will appear here with any response from the team.</p></div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <article class="farm-card complaint-card">
                    <div class="dashboard-heading">
                        <div><h3 data-no-translate><?= htmlspecialchars($item["subject"], ENT_QUOTES, "UTF-8") ?></h3><p><?= htmlspecialchars(ucfirst($item["category"]), ENT_QUOTES, "UTF-8") ?> · <?= htmlspecialchars($item["created_at"], ENT_QUOTES, "UTF-8") ?></p></div>
                        <span class="role-badge"><?= htmlspecialchars(ucfirst(str_replace("_", " ", $item["status"])), ENT_QUOTES, "UTF-8") ?></span>
                    </div>
                    <p data-no-translate><?= nl2br(htmlspecialchars($item["message"], ENT_QUOTES, "UTF-8")) ?></p>
                    <?php if (!empty($item["admin_reply"])): ?>
                        <div class="success"><strong>AGREA response:</strong><br><span data-no-translate><?= nl2br(htmlspecialchars($item["admin_reply"], ENT_QUOTES, "UTF-8")) ?></span></div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?= $pager->links() ?>
        <?php endif; ?>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
