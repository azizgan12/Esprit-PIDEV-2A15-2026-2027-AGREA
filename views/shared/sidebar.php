<?php
$agreaAction = $_GET["action"] ?? "";
$agreaRole = $_SESSION["role"] ?? "";
$agreaName = $_SESSION["name"] ?? "";
$agreaInitial = $agreaName !== "" ? strtoupper(substr($agreaName, 0, 1)) : "A";

$agreaIsActive = static function (array $actions) use ($agreaAction): string {
    return in_array($agreaAction, $actions, true) ? " active" : "";
};
?>
<div class="sidebar-backdrop"></div>
<header class="app-sidebar" id="app-sidebar">
    <button class="sidebar-toggle" type="button" aria-label="Open navigation" aria-controls="app-navigation" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>
        </svg>
    </button>

    <a class="sidebar-brand" href="index.php?action=home">
        <span class="brand-mark"><img src="assets/images/logo/AGREA.png" alt="AGREA logo" onerror="this.replaceWith(document.createTextNode('A'))"></span>
        <span class="brand-text">AGREA<small>Grow greener</small></span>
    </a>

    <nav id="app-navigation" aria-label="Main navigation">
        <a class="<?= trim($agreaIsActive(["home"])) ?>" href="index.php?action=home">
            <span>Home</span>
        </a>
        <a class="<?= trim($agreaIsActive(["community", "createPost", "editPost", "deletePost", "toggleLike", "addComment", "deleteComment"])) ?>" href="index.php?action=community">
            <span>Community</span>
        </a>
        <?php if (in_array($agreaRole, ["farmer", "admin"], true)): ?>
            <a class="<?= trim($agreaIsActive(["farms", "farm", "saveFarm", "saveTree"])) ?>" href="index.php?action=farms">
                <span>My Farms</span>
            </a>
        <?php endif; ?>
        <?php if ($agreaRole === "admin"): ?>
            <a class="<?= trim($agreaIsActive(["users", "editUser", "adminUserFarms", "adminSaveFarm", "adminFarmTrees", "adminSaveTrees"])) ?>" href="index.php?action=users">
                <span>Users</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminCommunity"])) ?>" href="index.php?action=adminCommunity">
                <span>Moderation</span>
            </a>
        <?php endif; ?>
    </nav>

    <details class="account-menu">
        <summary aria-label="Open account menu">
            <span class="avatar account-avatar"><?= htmlspecialchars($agreaInitial, ENT_QUOTES, "UTF-8") ?></span>
            <span class="account-summary-text">
                <strong><?= htmlspecialchars($agreaName, ENT_QUOTES, "UTF-8") ?></strong>
                <small><?= htmlspecialchars(ucfirst($agreaRole), ENT_QUOTES, "UTF-8") ?></small>
            </span>
            <svg class="account-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </summary>
        <div class="account-dropdown">
            <a class="<?= trim($agreaIsActive(["profile"])) ?>" href="index.php?action=profile">My Profile</a>
            <a class="<?= trim($agreaIsActive(["editProfile"])) ?>" href="index.php?action=editProfile">Edit Profile</a>
            <a class="account-logout" href="index.php?action=logout">Log out</a>
        </div>
    </details>
</header>
