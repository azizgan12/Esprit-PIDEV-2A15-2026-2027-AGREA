<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home - <?= htmlspecialchars($siteName, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>

<main class="admin-container home-page">
    <section class="home-hero">
        <div class="home-hero-copy">
            <span class="home-eyebrow">YOUR AGREA SPACE</span>
            <h1>Welcome back, <?= htmlspecialchars(explode(" ", trim($user["name"]))[0], ENT_QUOTES, "UTF-8") ?>.</h1>
            <p>Manage your farms, learn from the community, and keep growing.</p>
            <a class="primary-action" href="index.php?action=community">Explore the community <span aria-hidden="true">→</span></a>
        </div>
        <div class="home-hero-art" aria-hidden="true">
            <span class="home-sun"></span>
            <span class="home-hill hill-back"></span>
            <span class="home-hill hill-front"></span>
            <span class="home-sprout">✳</span>
        </div>
    </section>
    <?php if ($announcement !== ""): ?>
        <div class="success" role="status">
            <strong><?= htmlspecialchars($siteName, ENT_QUOTES, "UTF-8") ?> announcement:</strong>
            <?= nl2br(htmlspecialchars($announcement, ENT_QUOTES, "UTF-8")) ?>
        </div>
    <?php endif; ?>

    <div class="home-section-heading">
        <div>
            <span class="home-eyebrow">GET STARTED</span>
            <h2>Your workspace</h2>
        </div>
        <p>Everything you need, all in one place.</p>
    </div>

    <section class="dashboard-grid home-grid" aria-label="AGREA workspace">
        <?php if (in_array($user["role"], ["farmer", "admin"], true)): ?>
            <a class="dashboard-card" href="index.php?action=farms">
                <span class="dashboard-card-icon" aria-hidden="true">🌱</span>
                <span class="dashboard-card-title">My Farms</span>
                <span class="dashboard-card-description">Keep farm details and tree records organized.</span>
                <span class="dashboard-card-link">Open farms →</span>
            </a>
        <?php endif; ?>
        <a class="dashboard-card" href="index.php?action=plantDoctor">
            <span class="dashboard-card-icon" aria-hidden="true">🔬</span>
            <span class="dashboard-card-title">Plant Doctor</span>
            <span class="dashboard-card-description">Send a photo of a sick plant and get a diagnosis with treatment steps.</span>
            <span class="dashboard-card-link">Diagnose a plant →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=equipment">
            <span class="dashboard-card-icon" aria-hidden="true">🚜</span>
            <span class="dashboard-card-title">Equipment</span>
            <span class="dashboard-card-description">Publish your machines and tools, or browse what the community owns.</span>
            <span class="dashboard-card-link">Open the catalogue →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=shop">
            <span class="dashboard-card-icon" aria-hidden="true">🧺</span>
            <span class="dashboard-card-title">Farm Shop</span>
            <span class="dashboard-card-description">Order milk, olive oil, fruits, and vegetables from local farmers.</span>
            <span class="dashboard-card-link">Shop fresh produce →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=community">
            <span class="dashboard-card-icon" aria-hidden="true">✦</span>
            <span class="dashboard-card-title">Community</span>
            <span class="dashboard-card-description">Share ideas and learn from other AGREA members.</span>
            <span class="dashboard-card-link">Join the conversation →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=training">
            <span class="dashboard-card-icon" aria-hidden="true">🌱</span>
            <span class="dashboard-card-title">Farmer Training</span>
            <span class="dashboard-card-description">Study practical farming courses and request a completion review.</span>
            <span class="dashboard-card-link">Explore courses →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=complaints">
            <span class="dashboard-card-icon" aria-hidden="true">✉</span>
            <span class="dashboard-card-title">Support & Complaints</span>
            <span class="dashboard-card-description">Send a complaint and follow the team's response.</span>
            <span class="dashboard-card-link">Contact support →</span>
        </a>
        <a class="dashboard-card" href="index.php?action=profile">
            <span class="dashboard-card-icon" aria-hidden="true">◎</span>
            <span class="dashboard-card-title">My Profile</span>
            <span class="dashboard-card-description">View your account details and update your information.</span>
            <span class="dashboard-card-link">View profile →</span>
        </a>
    </section>
</main>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
