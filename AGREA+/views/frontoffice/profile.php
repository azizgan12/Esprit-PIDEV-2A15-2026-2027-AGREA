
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
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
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
            <section class="profile-security-card" aria-labelledby="signin-heading">
                <h3 id="signin-heading">Sign-in security</h3>
                <p>Choose what happens after you type your password.</p>
                <?php
                $hasPhone = trim((string)($user["phone_number"] ?? "")) !== "";
                $choices = [
                    "none"  => [$user["role"] !== "admin", $user["role"] === "admin" ? "Not allowed for administrators." : "No second step."],
                    "sms"   => [$hasPhone, $hasPhone ? "A six-digit code is sent to " . $user["phone_number"] . "." : "Add a phone number to your profile first."],
                    "email" => [(int)$user["email_verified"] === 1, (int)$user["email_verified"] === 1 ? "A six-digit code is sent to " . $user["mail"] . "." : "Verify your email address first."],
                    "app"   => [true, "Codes from Google Authenticator or a similar app. Works offline."],
                ];
                ?>
                <form method="post" action="index.php?action=securitySettings" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="operation" value="update_login_method">
                    <fieldset class="method-list" data-rules="required">
                        <legend class="sr-only">Sign-in method</legend>
                        <?php foreach ($choices as $key => [$allowed, $hint]): ?>
                            <label class="method-option<?= $allowed ? "" : " is-disabled" ?>">
                                <input type="radio" name="login_method" value="<?= $key ?>" <?= $loginMethod === $key ? "checked" : "" ?> <?= $allowed ? "" : "disabled" ?>>
                                <span><strong><?= LoginSecurity::METHODS[$key] ?></strong><small><?= htmlspecialchars($hint, ENT_QUOTES, "UTF-8") ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <?php if ($appSecret !== ""): ?>
                        <div class="app-setup" data-show-when="login_method=app">
                            <p>1. In your authenticator app choose "Enter a setup key" and type this key:</p>
                            <code><?= trim(chunk_split($appSecret, 4, " ")) ?></code>
                            <p><a href="<?= htmlspecialchars(Totp::uri($appSecret, $user["mail"]), ENT_QUOTES, "UTF-8") ?>">Or open it in an app on this device</a></p>
                            <label for="app-code">2. Type the six-digit code the app shows</label>
                            <input id="app-code" name="app_code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" data-rules="required|code">
                        </div>
                    <?php endif; ?>

                    <label for="method-current-password">Current password</label>
                    <input id="method-current-password" type="password" name="current_password" autocomplete="current-password" data-rules="required">
                    <button type="submit">Save sign-in security</button>
                </form>
            </section>

            <section class="profile-security-card" aria-labelledby="change-password-heading">
                <h3 id="change-password-heading">Change password</h3>
                <form method="post" action="index.php?action=securitySettings" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="operation" value="change_password">
                    <label for="password-current">Current password</label>
                    <input id="password-current" type="password" name="current_password" autocomplete="current-password" data-rules="required">
                    <label for="password-new">New password</label>
                    <input id="password-new" type="password" name="new_password" autocomplete="new-password" data-rules="required|minlen:8|strong">
                    <p class="form-hint">At least 8 characters with uppercase, lowercase, a number, and a symbol.</p>
                    <label for="password-confirm">Confirm new password</label>
                    <input id="password-confirm" type="password" name="confirm_password" autocomplete="new-password" data-rules="required|minlen:8|match:password-new">
                    <button type="submit">Update password</button>
                </form>
            </section>
        </div>


            <section class="profile-security-card" aria-labelledby="passkeys-heading">
                <h3 id="passkeys-heading">Face ID &amp; passkeys</h3>
                <p>Sign in without a password using the passkey of this device — Face ID on iPhone, Windows Hello or a fingerprint reader on a PC.</p>
                <p class="error passkey-error" id="passkey-register-error" role="alert" hidden></p>
                <button type="button" class="primary-action" id="passkey-add-btn">Add a passkey on this device</button>
                <?php if (!empty($passkeys)): ?>
                    <ul class="passkey-list">
                        <?php foreach ($passkeys as $passkey): ?>
                            <li>
                                <span>
                                    <strong><?= htmlspecialchars($passkey["name"], ENT_QUOTES, "UTF-8") ?></strong>
                                    <small>added <?= htmlspecialchars(date("d M Y", strtotime($passkey["created_at"])), ENT_QUOTES, "UTF-8") ?><?= !empty($passkey["last_used_at"]) ? " · last used " . htmlspecialchars(date("d M Y", strtotime($passkey["last_used_at"])), ENT_QUOTES, "UTF-8") : "" ?></small>
                                </span>
                                <form method="post" action="index.php?action=passkeyDelete" onsubmit="return confirm('Remove this passkey?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="passkey_id" value="<?= (int)$passkey["passkey_id"] ?>">
                                    <button type="submit" class="text-danger">Remove</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="form-hint">No passkey on this account yet.</p>
                <?php endif; ?>
                <p class="form-hint">Passkeys work on localhost or HTTPS. On a phone, open the site over HTTPS to use Face ID.</p>
            </section>

    </section>

</div>

<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/passkeys.js?v=<?= filemtime(__DIR__ . "/../../assets/js/passkeys.js") ?>" defer></script>
</body>
</html>
