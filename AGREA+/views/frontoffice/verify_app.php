<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign-in verification - AGREA</title>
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
            <span class="auth-eyebrow">TWO-STEP VERIFICATION</span>
            <h2>Verify your sign-in</h2>
            <p>Open your authenticator app and enter the six-digit code shown for AGREA.</p>

            <?php if ($error !== ""): ?>
                <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=verifyApp" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="verify">
                <label for="code">Authenticator code</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" data-rules="required|code|maxlen:6">
                <button type="submit">Verify and sign in</button>
            </form>

            <p class="form-hint">A new code appears every 30 seconds. Never share it.</p>
            <p class="auth-footer"><a href="index.php?action=login">Cancel and back to login</a></p>
        </div>
    </main>
</div>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
