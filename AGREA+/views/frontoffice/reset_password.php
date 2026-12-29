<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password - AGREA</title>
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
            <span class="auth-eyebrow">ACCOUNT RECOVERY</span>
            <h2>Choose a new password</h2>
            <p>Use a strong password. This reset link can only be used once.</p>
            <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
            <?php if ($record): ?>
                <form method="post" action="index.php?action=resetPassword" data-auth-form="reset" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, "UTF-8") ?>">
                    <label for="password">New password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" data-password-strength data-rules="required|minlen:8|strong">
                    <div class="password-strength" id="password-strength" aria-live="polite">
                        <span class="password-strength-track"><span></span></span>
                        <strong>Strength: <span data-strength-label>Not entered</span></strong>
                        <small>At least 8 characters with uppercase, lowercase, a number, and a symbol.</small>
                    </div>
                    <label for="confirm_password">Confirm new password</label>
                    <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" data-confirm-password data-rules="required|minlen:8|match:password">
                    <button type="submit">Update password</button>
                </form>
            <?php endif; ?>
            <p class="auth-footer"><a href="index.php?action=forgotPassword">Request another link</a> · <a href="index.php?action=login">Login</a></p>
        </div>
    </main>
</div>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
