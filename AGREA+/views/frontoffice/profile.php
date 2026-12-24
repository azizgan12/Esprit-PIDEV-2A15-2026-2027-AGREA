
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
</head>

<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>

<div class="profile-container">

    <div class="profile-header">
        <h1>AGREA</h1>
        <p>My Profile</p>
    </div>

    <div class="profile-card">

        <div class="profile-picture">
            <?php if (!empty($user["profile_picture"])): ?>
                <img
                    src="<?= htmlspecialchars($user["profile_picture"]) ?>"
                    alt="Profile picture"
                >
            <?php else: ?>
                <div class="default-avatar">
                    <?= strtoupper(substr($user["name"], 0, 1)) ?>
                </div>
            <?php endif; ?>
        </div>

        <h2>
            <?= htmlspecialchars($user["name"]) ?>
        </h2>

        <span class="role">
            <?= htmlspecialchars(ucfirst($user["role"])) ?>
        </span>

        <div class="profile-information">

            <div class="profile-row">
                <strong>User ID</strong>
                <span><?= htmlspecialchars($user["user_id"]) ?></span>
            </div>

            <div class="profile-row">
                <strong>Birth Date</strong>
                <span><?= htmlspecialchars($user["birth_date"] ?? "Not provided") ?></span>
            </div>

            <div class="profile-row">
                <strong>Country</strong>
                <span><?= htmlspecialchars($user["country"] ?: "Not provided") ?></span>
            </div>

            <div class="profile-row">
                <strong>Phone Number</strong>
                <span><?= htmlspecialchars($user["phone_number"] ?: "Not provided") ?></span>
            </div>

            <div class="profile-row">
                <strong>Address</strong><span><?= htmlspecialchars($user["address"] ?: "Not provided") ?></span></div><div class="profile-row"><strong>CIN</strong><span><?= empty($user["cin"]) ? "Not provided" : "••••" . htmlspecialchars(substr($user["cin"], -4)) ?></span></div><div class="profile-row"><strong>Email</strong>
                <span><?= htmlspecialchars($user["mail"]) ?></span>
            </div>

            <div class="profile-row">
                <strong>Account Created</strong>
                <span><?= htmlspecialchars($user["created_at"]) ?></span>
            </div>

        </div>

        <div class="profile-actions">
            <a href="index.php?action=editProfile">Edit Profile</a>
            <a href="index.php?action=logout" class="logout-btn">Logout</a>
        </div>

    </div>

    <section class="profile-security" aria-labelledby="security-heading">
        <header class="profile-security-header">
            <h2 id="security-heading">Security</h2>
            <p>Protect your account and manage how you sign in.</p>
        </header>

        <?php if (!empty($securityFlash["message"])): ?>
            <div class="<?= ($securityFlash["type"] ?? "") === "success" ? "success" : "error" ?>" role="<?= ($securityFlash["type"] ?? "") === "success" ? "status" : "alert" ?>">
                <?= htmlspecialchars($securityFlash["message"], ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <div class="profile-security-grid">
            <section class="profile-security-card" aria-labelledby="two-factor-heading">
                <h3 id="two-factor-heading">Two-factor authentication</h3>
                <?php if ($user["role"] === "admin"): ?>
                    <p>Two-factor authentication is required for administrator accounts. A code is sent to your verified phone or email.</p>
                <?php elseif (trim((string)($user["phone_number"] ?? "")) !== ""): ?>
                    <p>SMS verification is active while your account has a phone number.</p>
                <?php elseif ((int)$user["email_verified"] !== 1): ?>
                    <p>Verify your email address before enabling email two-factor authentication.</p>
                <?php else: ?>
                    <p>When enabled, a six-digit code will be sent to your email each time you sign in.</p>
                    <form method="post" action="index.php?action=securitySettings">
                        <?= csrf_field() ?>
                        <input type="hidden" name="operation" value="update_two_factor">
                        <input type="hidden" name="two_factor_enabled" value="0">
                        <label for="two-factor-current-password">Current password</label>
                        <input id="two-factor-current-password" type="password" name="current_password" autocomplete="current-password" required>
                        <label class="profile-security-checkbox">
                            <input type="checkbox" name="two_factor_enabled" value="1" <?= (int)$user["two_factor_enabled"] === 1 ? "checked" : "" ?>>
                            <span>Enable email two-factor authentication</span>
                        </label>
                        <button type="submit">Save two-factor settings</button>
                    </form>
                <?php endif; ?>
            </section>

            <section class="profile-security-card" aria-labelledby="change-password-heading">
                <h3 id="change-password-heading">Change password</h3>
                <form method="post" action="index.php?action=securitySettings">
                    <?= csrf_field() ?>
                    <input type="hidden" name="operation" value="change_password">
                    <label for="password-current">Current password</label>
                    <input id="password-current" type="password" name="current_password" autocomplete="current-password" required>
                    <label for="password-new">New password</label>
                    <input id="password-new" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                    <p class="form-hint">At least 8 characters with uppercase, lowercase, a number, and a symbol.</p>
                    <label for="password-confirm">Confirm new password</label>
                    <input id="password-confirm" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                    <button type="submit">Update password</button>
                </form>
            </section>
        </div>
    </section>

</div>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
