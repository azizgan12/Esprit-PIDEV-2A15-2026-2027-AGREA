<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - <?= htmlspecialchars($siteName, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<header class="header">
    <h1><?= htmlspecialchars($siteName, ENT_QUOTES, "UTF-8") ?></h1>
    <p>Administration Back Office</p>
</header>

<main class="admin-container">
    <div class="dashboard-heading">
        <div>
            <h2>Welcome, <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></h2>
            <p>Manage AGREA accounts, member support, training, and platform activity.</p>
        </div>
        <span class="role-badge">Administrator</span>
    </div>

    <section class="admin-stats" aria-label="User totals">
        <div class="admin-stat-card"><h3><?= (int)$counts["total"] ?></h3><p>Total Users</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["farmers"] ?></h3><p>Farmers</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["clients"] ?></h3><p>Clients</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["employees"] ?></h3><p>Employees</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["suppliers"] ?></h3><p>Suppliers</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["experts"] ?></h3><p>Experts</p></div>
        <div class="admin-stat-card"><h3><?= (int)$counts["admins"] ?></h3><p>Administrators</p></div>
    </section>

    <section class="dashboard-section">
        <h2>Administration</h2>
        <div class="dashboard-grid">
            <a class="dashboard-card" href="index.php?action=users">
                <span class="dashboard-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                <span class="dashboard-card-title">User Management</span>
                <span class="dashboard-card-description">View, edit, and manage registered user profiles.</span>
                <span class="dashboard-card-link">Manage users →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=editProfile">
                <span class="dashboard-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span>
                <span class="dashboard-card-title">My Admin Profile</span>
                <span class="dashboard-card-description">Update your own contact details and profile picture.</span>
                <span class="dashboard-card-link">Edit my profile →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=adminCommunity">
                <span class="dashboard-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                <span class="dashboard-card-title">Community Moderation</span>
                <span class="dashboard-card-description">Review posts and comments published by members.</span>
                <span class="dashboard-card-link">Moderate community →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=adminComplaints">
                <span class="dashboard-card-icon" aria-hidden="true">✉</span>
                <span class="dashboard-card-title">Complaint Management</span>
                <span class="dashboard-card-description">Review member complaints, respond, and track their status.</span>
                <span class="dashboard-card-link">Review complaints →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=adminTraining">
                <span class="dashboard-card-icon" aria-hidden="true">🌱</span>
                <span class="dashboard-card-title">Farmer Training</span>
                <span class="dashboard-card-description">Publish courses, review completion requests, and approve farmer training.</span>
                <span class="dashboard-card-link">Manage training →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=adminReports">
                <span class="dashboard-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></span>
                <span class="dashboard-card-title">Reports</span>
                <span class="dashboard-card-description">Review platform totals and activity for a selected date range.</span>
                <span class="dashboard-card-link">View reports →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=treeStats">
                <span class="dashboard-card-icon" aria-hidden="true">🌳</span>
                <span class="dashboard-card-title">Trees Statistics</span>
                <span class="dashboard-card-description">Tree types, locations, ages and farm totals across the whole database.</span>
                <span class="dashboard-card-link">View statistics →</span>
            </a>
            <a class="dashboard-card" href="index.php?action=platformSettings">
                <span class="dashboard-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 5.77 15a1.65 1.65 0 0 0-1.51-1H4a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span>
                <span class="dashboard-card-title">Platform Settings</span>
                <span class="dashboard-card-description">Set the platform name, support contact, announcement, and registration status.</span>
                <span class="dashboard-card-link">Manage settings →</span>
            </a>
        </div>
    </section>

    <p class="dashboard-footer">
        Signed in as <?= htmlspecialchars($user["mail"], ENT_QUOTES, "UTF-8") ?>
        <span>·</span> <a href="index.php?action=logout">Logout</a>
    </p>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
