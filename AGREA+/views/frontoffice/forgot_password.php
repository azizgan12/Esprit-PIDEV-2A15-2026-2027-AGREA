<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot password - AGREA</title>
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
            <h2>Forgot your password?</h2>
            <p>Enter your account email and we’ll send you a secure reset link.</p>
            <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
            <?php if ($success !== ""): ?><div class="success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
            <form method="post" action="index.php?action=forgotPassword" novalidate>
                <?= csrf_field() ?>
                <label for="mail">Email</label>
                <input id="mail" type="text" inputmode="email" name="mail" autocomplete="email" value="<?= htmlspecialchars($_POST["mail"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|email">
                <button type="submit">Send reset link</button>
            </form>
            <p class="auth-footer"><a href="index.php?action=login">Back to login</a></p>
        </div>
    </main>
</div>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
