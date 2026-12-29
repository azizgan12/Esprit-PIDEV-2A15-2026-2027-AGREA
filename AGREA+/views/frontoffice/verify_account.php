<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify account - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="auth-page">
<div class="auth-shell">
    <?php require __DIR__ . "/../shared/auth_hero.php"; ?>
    <main class="auth-panel">
        <div class="auth-container">
            <span class="auth-eyebrow">SECURE YOUR ACCOUNT</span>
            <h2>One last step</h2>
            <p>Enter the one-time code sent to your email to activate your account.</p>

            <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
            <?php if ($success !== ""): ?><div class="success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

            <div class="verification-step">
                <span class="verification-icon" aria-hidden="true">✉</span>
                <div class="verification-copy">
                    <strong>Email address</strong>
                    <span><?= htmlspecialchars($user["mail"], ENT_QUOTES, "UTF-8") ?></span>
                </div>
                <span class="verification-status">Pending</span>
            </div>

            <?php if ((int)$user["email_verified"] !== 1): ?>
                <form method="post" action="index.php?action=verifyEmail" data-auth-form="email-code" novalidate>
                    <?= csrf_field() ?>
                    <label for="code">6-digit email code</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" data-rules="required|code|maxlen:6">
                    <button type="submit">Verify email</button>
                </form>
                <form method="post" action="index.php?action=resendVerification" class="resend-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="channel" value="email">
                    <button class="secondary-action" type="submit">Resend email code</button>
                </form>
            <?php endif; ?>

            <?php if ($devCode !== ""): ?>
                <div class="dev-code" role="status">
                    <strong>Development mode</strong>
                    <span>
                        Email delivery is set to <code>log</code>, so the message is written to
                        <code>storage/logs/mail.log</code>. Your code:
                        <b><?= htmlspecialchars($devCode, ENT_QUOTES, "UTF-8") ?></b>
                    </span>
                </div>
            <?php endif; ?>

            <p class="form-hint">Your phone number is already confirmed. This step only verifies the email address.</p>

            <p class="auth-footer"><a href="index.php?action=login">Back to login</a></p>
        </div>
    </main>
</div>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
