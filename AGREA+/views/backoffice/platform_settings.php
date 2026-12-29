<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Platform Settings - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Platform Settings</h2><p>Manage public contact details, announcements, and account registration.</p></div>
        <span class="role-badge">Administrator</span>
    </div>

    <?php if ($flash): ?>
        <div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= htmlspecialchars($flash[1], ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>

    <section class="dashboard-section">
        <form method="post" action="index.php?action=platformSettings" novalidate>
            <?= csrf_field() ?>
            <label for="site_name">Platform name</label>
            <input id="site_name" name="site_name" type="text" value="<?= htmlspecialchars($formValues["site_name"], ENT_QUOTES, "UTF-8") ?>" data-rules="required|maxlen:80">

            <label for="support_email">Support email</label>
            <input id="support_email" name="support_email" type="text" inputmode="email" value="<?= htmlspecialchars($formValues["support_email"], ENT_QUOTES, "UTF-8") ?>" placeholder="support@example.com" data-rules="email|maxlen:254">
            <small>Shown on the member support and complaints page.</small>

            <label for="announcement">Announcement for members</label>
            <textarea id="announcement" name="announcement" rows="5" data-rules="maxlen:2000"><?= htmlspecialchars($formValues["announcement"], ENT_QUOTES, "UTF-8") ?></textarea>
            <small>Leave blank to hide the announcement from the home page.</small>

            <?php $registrationChecked = $formValues["registration_open"] === "1"; ?>
            <label class="settings-checkbox">
                <input type="checkbox" name="registration_open" value="1" <?= $registrationChecked ? "checked" : "" ?>>
                Allow new account registrations
            </label>

            <button type="submit" class="primary-action">Save settings</button>
        </form>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
