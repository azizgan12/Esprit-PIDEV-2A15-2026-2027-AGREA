
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Profile - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>

<div class="auth-container">

    <h1>AGREA</h1>
    <h2>Edit My Profile</h2>
    <p>Update your personal information.</p>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="index.php?action=editProfile"
          enctype="multipart/form-data" novalidate>
<?= csrf_field() ?>

        <label>Profile Picture</label>

        <?php if (!empty($user["profile_picture"])): ?>
            <img
                src="<?= htmlspecialchars($user["profile_picture"]) ?>"
                alt="Current profile picture"
                width="100"
                height="100"
                style="display:block; object-fit:cover; border-radius:50%; margin:10px 0;"
            >
        <?php endif; ?>

        <input type="file"
               name="profile_picture"
               accept="image/jpeg,image/png,image/webp" data-rules="filemb:2">

        <small>JPG, PNG or WEBP. Maximum size: 2 MB.</small>

        <label>Full Name *</label>
        <input type="text"
               name="name"
               value="<?= htmlspecialchars($user["name"]) ?>" data-rules="required|person|minlen:2|maxlen:100">

        <label>Birth Date</label>
        <input type="date"
               name="birth_date"
               value="<?= htmlspecialchars($user["birth_date"] ?? "") ?>" data-rules="birthdate">

        <label>Country</label>
        <input type="text"
               name="country"
               value="<?= htmlspecialchars($user["country"] ?? "") ?>" data-rules="person|maxlen:100">

        <label for="address">Address (private)</label><input id="address" name="address" autocomplete="street-address" value='<?= htmlspecialchars($_POST["address"] ?? $user["address"] ?? "", ENT_QUOTES, "UTF-8") ?>' data-rules="maxlen:255">
<label for="cin">CIN (private, 8 digits)</label><input id="cin" name="cin" inputmode="numeric" value='<?= htmlspecialchars($_POST["cin"] ?? $user["cin"] ?? "", ENT_QUOTES, "UTF-8") ?>' data-rules="cin|maxlen:8">
<label>Phone Number</label>
        <input type="text" inputmode="tel"
               name="phone_number"
               value="<?= htmlspecialchars($user["phone_number"] ?? "") ?>" data-rules="phone">

        <label>Email *</label>
        <input type="text" inputmode="email"
               name="mail"
               value="<?= htmlspecialchars($user["mail"]) ?>" data-rules="required|email">

        <button type="submit">Save Changes</button>

    </form>

    <p>
        <a href="index.php?action=profile">Cancel and return to profile</a>
    </p>

</div>

<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
