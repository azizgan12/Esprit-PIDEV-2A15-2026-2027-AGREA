<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="auth-page agrea-auth">
<?php if (isset($_GET["expired"])): ?><div class="error" role="status">Session expired after 30 minutes of inactivity. Please sign in again.</div><?php endif; ?>

<div class="auth-shell">

    <?php require __DIR__ . "/../shared/auth_hero.php"; ?>

    <main class="auth-panel">
        <div class="auth-container">
            <p class="auth-back"><a href="index.php?action=landing">← AGREA</a></p>

            <p class="login-eyebrow">AGREA MEMBER ACCESS</p>
            <h1>Welcome back.</h1>
            <p class="login-intro">Sign in to your account and pick up where your field work left off.</p>

            <?php if (!empty($error)): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["success"])): ?>
                <div class="success" role="status">
                    Login successful! Welcome to AGREA.
                </div>
            <?php endif; ?>
            <?php if (isset($_GET["reset"])): ?>
                <div class="success" role="status">Your password has been updated. Sign in with your new password.</div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=login" data-auth-form="login" novalidate>
<?= csrf_field() ?>

                <label for="mail">Email</label>
                <input id="mail" type="text" inputmode="email" name="mail" placeholder="you@example.com" autocomplete="email" value="<?= htmlspecialchars($_POST["mail"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|email">

                <label for="password">Password</label>
                <input id="password" type="password" name="password" placeholder="Your password" autocomplete="current-password" data-rules="required">
                <p class="auth-inline-link"><a href="index.php?action=forgotPassword">Forgot your password?</a></p>

                <?= captcha_field("login") ?>
                <button type="submit">Login</button>

            </form>

            <div class="passkey-box">
                <button type="button" class="passkey-btn" id="passkey-login-btn">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 11c0-2.2 1.8-4 4-4s4 1.8 4 4"/><path d="M12 11a8 8 0 0 0-3 6.2"/><path d="M16 11v2a6 6 0 0 1-1.2 3.6"/><path d="M8 12a8 8 0 0 1 14.5-4.5"/></svg>
                    Sign in with Face ID / fingerprint
                </button>
                <p class="passkey-note">Uses the passkey saved on this device — Face ID on iPhone, Windows Hello on a PC.</p>
                <p class="error passkey-error" id="passkey-login-error" role="alert" hidden></p>
            </div>

            <p>
                Don't have an account?
                <a href="index.php?action=register">Register</a>
            </p>

        </div>
    </main>

</div>

<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/passkeys.js?v=<?= filemtime(__DIR__ . "/../../assets/js/passkeys.js") ?>" defer></script>
</body>
</html>
