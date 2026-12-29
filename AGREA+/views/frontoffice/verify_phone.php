<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your phone - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="auth-page agrea-auth">
<div class="auth-shell">
    <?php require __DIR__ . "/../shared/auth_hero.php"; ?>
    <main class="auth-panel">
        <div class="auth-container">
            <p class="auth-back"><a href="index.php?action=landing">← AGREA</a></p>
            <p class="login-eyebrow">TWO-STEP VERIFICATION</p>
            <h1>Check your phone</h1>
            <p class="login-intro">
                <?= $mode === "login"
                    ? "Enter the six-digit code to finish signing in."
                    : "Enter the six-digit code to activate your account." ?>
            </p>

            <p class="form-hint"><?= htmlspecialchars(agrea_sms_delivery_hint((string)$user["phone_number"]), ENT_QUOTES, "UTF-8") ?></p>

            <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
            <?php if ($success !== ""): ?><div class="success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

            <div class="verification-step">
                <span class="verification-icon" aria-hidden="true">&#9742;</span>
                <div class="verification-copy">
                    <strong>Phone number</strong>
                    <span><?= htmlspecialchars(agrea_mask_phone((string)$user["phone_number"]), ENT_QUOTES, "UTF-8") ?></span>
                </div>
                <span class="verification-status">Pending</span>
            </div>

            <form method="post" action="index.php?action=verifyPhone" data-auth-form="sms-code" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="verify">
                <label for="code">6-digit SMS code</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" data-rules="required|code|maxlen:6">
                <button type="submit">Verify phone</button>
            </form>

            <form method="post" action="index.php?action=verifyPhone" class="resend-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="resend">
                <button class="secondary-action" type="submit">Send a new code</button>
            </form>

            <?php if ($devCode !== ""): ?>
                <div class="dev-code" role="status">
                    <strong>Development mode</strong>
                    <span>
                        No SMS provider is configured, so the code is shown here and
                        written to <code>storage/logs/sms.log</code>:
                        <b><?= htmlspecialchars($devCode, ENT_QUOTES, "UTF-8") ?></b>
                    </span>
                </div>
            <?php endif; ?>

            <p class="form-hint">The code expires after 5 minutes and allows 5 attempts. If you did not request it, ignore this page.</p>

            <p class="auth-footer"><a href="index.php?action=login">Cancel and back to login</a></p>
        </div>
    </main>
</div>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
