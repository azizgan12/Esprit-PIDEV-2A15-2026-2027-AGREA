<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - AGREA</title>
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

            <p class="login-eyebrow">AGREA MEMBER ACCESS</p>
            <h1>Create your account</h1>
            <p class="login-intro">Join AGREA and grow a greener future.</p>

            <?php if (!empty($error)): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($registrationOpen)): ?>
            <form method="POST" action="index.php?action=register" data-auth-form="register" novalidate>
<?= csrf_field() ?>

                <div class="form-grid">
                    <div class="full">
                        <label for="name">Full Name *</label>
                        <input id="name" type="text" name="name" autocomplete="name" value="<?= htmlspecialchars($_POST["name"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|person|minlen:2|maxlen:100">
                    </div>

                    <div>
                        <label for="birth_date">Birth Date</label>
                        <input id="birth_date" type="date" name="birth_date" value="<?= htmlspecialchars($_POST["birth_date"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="birthdate">
                    </div>

                    <div>
                        <label for="country">Country</label>
                        <input id="country" type="text" name="country" autocomplete="country-name" value="<?= htmlspecialchars($_POST["country"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="person|maxlen:100">
                    </div>

                    <div>
                        <label for="address">Address (private)</label>
                        <input id="address" name="address" autocomplete="street-address" value="<?= htmlspecialchars($_POST["address"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="maxlen:255">
                    </div>

                    <div>
                        <label for="cin">CIN (private, 8 digits)</label>
                        <input id="cin" name="cin" inputmode="numeric" value="<?= htmlspecialchars($_POST["cin"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="cin|maxlen:8">
                    </div>

                    <div class="full">
                        <label for="phone_number">Phone Number *</label>
                        <input id="phone_number" type="text" inputmode="tel" name="phone_number" autocomplete="tel" placeholder="+216 12 345 678" value="<?= htmlspecialchars($_POST["phone_number"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|phone">
                        <small><?= htmlspecialchars(agrea_sms_channel_note(), ENT_QUOTES, "UTF-8") ?></small>
                    </div>

                    <div class="full">
                        <label for="role">I am a *</label>
                        <select id="role" name="role" data-rules="required">
                            <?php foreach (["farmer" => "Farmer", "client" => "Client", "employee" => "Employee", "supplier" => "Supplier", "expert" => "Expert"] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= ($role ?? "farmer") === $value ? "selected" : "" ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="full">
                        <label for="mail">Email *</label>
                        <input id="mail" type="text" inputmode="email" name="mail" autocomplete="email" value="<?= htmlspecialchars($_POST["mail"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|email">
                    </div>

                    <div>
                        <label for="password">Password *</label>
                        <input id="password" type="password" name="password" autocomplete="new-password" data-password-strength data-rules="required|minlen:8|strong">
                        <div class="password-strength" id="password-strength" aria-live="polite">
                            <span class="password-strength-track"><span></span></span>
                            <strong>Strength: <span data-strength-label>Not entered</span></strong>
                            <small>At least 8 characters with uppercase, lowercase, a number, and a symbol.</small>
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password">Confirm Password *</label>
                        <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" data-confirm-password data-rules="required|minlen:8|match:password">
                    </div>
                </div>

                <?= captcha_field("register") ?>
                <button type="submit">Create Account</button>

            </form>

            <p>Already have an account?
                <a href="index.php?action=login">Login</a>
            </p>
            <p class="auth-legal">We text a six-digit code to your phone, then confirm your email. The account stays inactive until both checks pass.</p>
            <?php else: ?>
                <p><a href="index.php?action=login">Return to login</a></p>
            <?php endif; ?>

        </div>
    </main>

</div>

<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
