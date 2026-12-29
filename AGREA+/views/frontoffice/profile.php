<?php
$p = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$memberSince = !empty($user["created_at"]) ? date("d M Y", strtotime($user["created_at"])) : "—";
$birthDate = !empty($user["birth_date"]) ? date("d M Y", strtotime($user["birth_date"])) : "Not provided";
$initials = strtoupper(mb_substr((string)$user["name"], 0, 1));
?>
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

<main class="admin-container profile-page">
    <header class="prof-head">
        <div>
            <p class="home-eyebrow">Account</p>
            <h1 class="prof-title">My profile</h1>
            <p class="prof-sub">Your details, your security, your sign-in.</p>
        </div>
        <div class="prof-head-actions">
            <a class="primary-action" href="index.php?action=editProfile">Edit profile</a>
            <a class="pd-btn-ghost" href="index.php?action=logout">Log out</a>
        </div>
    </header>

    <div class="prof-grid">
        <section class="prof-card prof-id" aria-label="Identity">
            <div class="prof-cover" aria-hidden="true"></div>
            <div class="prof-id-body">
                <span class="prof-avatar">
                    <?php if (!empty($user["profile_picture"])): ?>
                        <img src="<?= $p($user["profile_picture"]) ?>" alt="Profile picture">
                    <?php else: ?>
                        <?= $p($initials) ?>
                    <?php endif; ?>
                </span>
                <h2 class="prof-name"><?= $p($user["name"]) ?></h2>
                <span class="role-badge"><?= $p(ucfirst($user["role"])) ?></span>
                <ul class="prof-meta">
                    <li><span>Email</span><strong><?= $p($user["mail"]) ?></strong></li>
                    <li><span>Phone</span><strong><?= $p($user["phone_number"] ?: "Not provided") ?></strong></li>
                    <li><span>Member since</span><strong><?= $p($memberSince) ?></strong></li>
                </ul>
            </div>
        </section>

        <section class="prof-card prof-details" aria-label="Personal details">
            <div class="prof-card-head">
                <h3>Personal details</h3>
                <a href="index.php?action=editProfile">Edit</a>
            </div>
            <dl class="prof-facts">
                <div><dt>Date of birth</dt><dd><?= $p($birthDate) ?></dd></div>
                <div><dt>Country</dt><dd><?= $p($user["country"] ?: "Not provided") ?></dd></div>
                <div><dt>Address</dt><dd><?= $p($user["address"] ?: "Not provided") ?></dd></div>
                <div><dt>CIN</dt><dd><?= empty($user["cin"]) ? "Not provided" : "••••" . $p(substr((string)$user["cin"], -4)) ?></dd></div>
                <div><dt>User ID</dt><dd>#<?= (int)$user["user_id"] ?></dd></div>
                <div><dt>Account created</dt><dd><?= $p($memberSince) ?></dd></div>
            </dl>
        </section>
    </div>

    <section class="prof-security" aria-labelledby="security-heading">
        <header class="prof-sec-head">
            <h2 id="security-heading">Security</h2>
            <p>Protect your account and manage how you sign in.</p>
        </header>

        <?php if (!empty($securityFlash["message"])): ?>
            <div class="<?= ($securityFlash["type"] ?? "") === "success" ? "success" : "error" ?>" role="<?= ($securityFlash["type"] ?? "") === "success" ? "status" : "alert" ?>">
                <?= $p($securityFlash["message"]) ?>
            </div>
        <?php endif; ?>

        <div class="prof-security-grid">
            <section class="prof-card prof-security-card" aria-labelledby="signin-heading">
                <h3 id="signin-heading">Sign-in security</h3>
                <p>Choose what happens after you type your password.</p>
                <?php
                $hasPhone = trim((string)($user["phone_number"] ?? "")) !== "";
                $choices = [
                    "none"  => [true, $user["role"] === "admin" ? "Administrator sign-in uses your password only." : "No second step."],
                    "sms"   => [$hasPhone, $hasPhone ? "A six-digit code is sent to " . $user["phone_number"] . "." : "Add a phone number to your profile first."],
                    "email" => [(int)$user["email_verified"] === 1, (int)$user["email_verified"] === 1 ? "A six-digit code is sent to " . $user["mail"] . "." : "Verify your email address first."],
                    "app"   => [true, "Codes from Google Authenticator or a similar app. Works offline."],
                ];
                if ($user["role"] === "admin") {
                    $choices = ["none" => $choices["none"]];
                }
                ?>
                <form method="post" action="index.php?action=securitySettings" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="operation" value="update_login_method">
                    <fieldset class="method-list" data-rules="required">
                        <legend class="sr-only">Sign-in method</legend>
                        <?php foreach ($choices as $key => [$allowed, $hint]): ?>
                            <label class="method-option<?= $allowed ? "" : " is-disabled" ?>">
                                <input type="radio" name="login_method" value="<?= $key ?>" <?= $loginMethod === $key ? "checked" : "" ?> <?= $allowed ? "" : "disabled" ?>>
                                <span><strong><?= LoginSecurity::METHODS[$key] ?></strong><small><?= $p($hint) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <?php if ($appSecret !== ""): ?>
                        <div class="app-setup" data-show-when="login_method=app">
                            <p>1. In your authenticator app choose "Enter a setup key" and type this key:</p>
                            <code><?= trim(chunk_split($appSecret, 4, " ")) ?></code>
                            <p><a href="<?= $p(Totp::uri($appSecret, $user["mail"])) ?>">Or open it in an app on this device</a></p>
                            <label for="app-code">2. Type the six-digit code the app shows</label>
                            <input id="app-code" name="app_code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" data-rules="required|code">
                        </div>
                    <?php endif; ?>

                    <label for="method-current-password">Current password</label>
                    <input id="method-current-password" type="password" name="current_password" autocomplete="current-password" data-rules="required">
                    <button type="submit">Save sign-in security</button>
                </form>
            </section>

            <section class="prof-card prof-security-card" aria-labelledby="change-password-heading">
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

            <section class="prof-card prof-security-card" aria-labelledby="passkeys-heading">
                <h3 id="passkeys-heading">Face ID &amp; passkeys</h3>
                <p>Sign in without a password using the passkey of this device — Face ID on iPhone, Windows Hello or a fingerprint reader on a PC.</p>
                <p class="error passkey-error" id="passkey-register-error" role="alert" hidden></p>
                <button type="button" class="primary-action" id="passkey-add-btn">Add a passkey on this device</button>
                <?php if (!empty($passkeys)): ?>
                    <ul class="passkey-list">
                        <?php foreach ($passkeys as $passkey): ?>
                            <li>
                                <span>
                                    <strong><?= $p($passkey["name"]) ?></strong>
                                    <small>added <?= $p(date("d M Y", strtotime($passkey["created_at"]))) ?><?= !empty($passkey["last_used_at"]) ? " · last used " . $p(date("d M Y", strtotime($passkey["last_used_at"]))) : "" ?></small>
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
        </div>
    </section>
</main>

<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/passkeys.js?v=<?= filemtime(__DIR__ . "/../../assets/js/passkeys.js") ?>" defer></script>
</body>
</html>
