<?php
require_once __DIR__ . "/../../config/icons.php";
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

    <button class="agr-bell" id="agr-bell" type="button" aria-label="Notifications" aria-controls="agr-bell-panel" aria-expanded="false">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        <span class="agr-bell-count" id="agr-bell-count" hidden>0</span>
    </button>
    <div class="agr-bell-panel" id="agr-bell-panel" hidden>
        <div class="agr-bell-head">
            <strong>Notifications</strong>
            <button type="button" id="agr-bell-readall">Mark all read</button>
        </div>
        <ul class="agr-bell-list" id="agr-bell-list"></ul>
        <p class="agr-bell-empty" id="agr-bell-empty">Nothing new for now.</p>
    </div>
    <script>window.AGREA_CSRF = <?= json_encode(csrf_token()) ?>;</script>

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
            <a class="<?= trim($agreaIsActive(["profile"])) ?>" href="index.php?action=profile"><span class="acct-icon" aria-hidden="true"><?= agrea_svg_icon("user") ?></span>My Profile</a>
            <a class="<?= trim($agreaIsActive(["editProfile"])) ?>" href="index.php?action=editProfile"><span class="acct-icon" aria-hidden="true"><?= agrea_svg_icon("pencil") ?></span>Edit Profile</a>
            <a class="account-logout" href="index.php?action=logout"><span class="acct-icon" aria-hidden="true"><?= agrea_svg_icon("logout") ?></span>Log out</a>
        </div>
    </details>
</header>
<aside class="ig-drawer" id="app-navigation" aria-label="Menu" inert>
    <div class="ig-drawer-head">
        <strong>AGREA</strong>
        <button class="ig-drawer-close" type="button" aria-label="Close navigation">✕</button>
    </div>
    <nav aria-label="Main navigation">
        <a class="<?= trim($agreaIsActive(["home"])) ?>" href="index.php?action=home">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("home") ?></span>
            <span>Dashboard</span>
        </a>
        <a class="<?= trim($agreaIsActive(["community", "createPost", "editPost", "deletePost", "toggleLike", "addComment", "deleteComment"])) ?>" href="index.php?action=community">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("users") ?></span>
            <span>Community</span>
        </a>
        <a class="<?= trim($agreaIsActive(["plantDoctor", "plantScan", "plantScanSave"])) ?>" href="index.php?action=plantDoctor">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("leaf") ?></span>
            <span>Plant Doctor</span>
        </a>
        <a class="<?= trim($agreaIsActive(["chatbot"])) ?>" href="index.php?action=chatbot">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("sparkles") ?></span>
            <span>Assistant</span>
        </a>
        <a class="<?= trim($agreaIsActive(["equipment", "equipmentSave", "equipmentItem"])) ?>" href="index.php?action=equipment">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("package") ?></span>
            <span>Equipment</span>
        </a>
        <a class="<?= trim($agreaIsActive(["shop", "productSave", "cart", "cartAdd", "cartUpdate", "checkout", "myOrders", "sellerOrders", "orderStatus"])) ?>" href="index.php?action=shop">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("cart") ?></span>
            <span>Farm Shop</span>
        </a>
        <a class="<?= trim($agreaIsActive(["training"])) ?>" href="index.php?action=training">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("cap") ?></span>
            <span>Farmer Training</span>
        </a>
        <a class="<?= trim($agreaIsActive(["complaints"])) ?>" href="index.php?action=complaints">
            <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("message") ?></span>
            <span>My Complaints</span>
        </a>
        <?php if (in_array($agreaRole, ["farmer", "admin"], true)): ?>
            <a class="<?= trim($agreaIsActive(["farms", "farm", "saveFarm", "saveTree"])) ?>" href="index.php?action=farms">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("sprout") ?></span>
                <span>My Farms</span>
            </a>
        <?php endif; ?>
        <?php if ($agreaRole === "admin"): ?>
            <a class="<?= trim($agreaIsActive(["users", "editUser", "adminUserFarms", "adminSaveFarm", "adminFarmTrees", "adminSaveTrees"])) ?>" href="index.php?action=users">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("user") ?></span>
                <span>Users</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminCommunity"])) ?>" href="index.php?action=adminCommunity">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("shield") ?></span>
                <span>Moderation</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminComplaints"])) ?>" href="index.php?action=adminComplaints">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("mail") ?></span>
                <span>Complaint Management</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminTraining"])) ?>" href="index.php?action=adminTraining">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("book") ?></span>
                <span>Training Management</span>
            </a>
            <a class="<?= trim($agreaIsActive(["treeStats"])) ?>" href="index.php?action=treeStats">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("tree") ?></span>
                <span>Trees Statistics</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminReports"])) ?>" href="index.php?action=adminReports">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("chart") ?></span>
                <span>Reports</span>
            </a>
            <a class="<?= trim($agreaIsActive(["adminAuditLogs"])) ?>" href="index.php?action=adminAuditLogs">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("receipt") ?></span>
                <span>Administrator Activity</span>
            </a>
            <a class="<?= trim($agreaIsActive(["platformSettings"])) ?>" href="index.php?action=platformSettings">
                <span class="nav-icon" aria-hidden="true"><?= agrea_svg_icon("settings") ?></span>
                <span>Platform Settings</span>
            </a>
        <?php endif; ?>
    </nav>

    <?php $agreaLanguageInSidebar = true; require __DIR__ . "/language_switcher.php"; unset($agreaLanguageInSidebar); ?>

</aside>

<div class="agrea-aw" id="agrea-aw">
    <button class="agrea-aw-toggle" id="agrea-aw-toggle" type="button" aria-label="Open the AGREA assistant" aria-expanded="false">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </button>
    <section class="agrea-aw-panel" id="agrea-aw-panel" hidden aria-label="AGREA assistant">
        <header class="agrea-aw-head">
            <strong>AGREA Assistant</strong>
            <span class="agrea-aw-head-actions">
                <a id="agrea-aw-full" href="index.php?action=chatbot">Full page</a>
                <button type="button" id="agrea-aw-close" aria-label="Close">✕</button>
            </span>
        </header>
        <div class="agrea-aw-thread" id="agrea-aw-thread">
            <p class="form-hint">Ask about plants, the weather, equipment or the shop.</p>
        </div>
        <form class="agrea-aw-form" id="agrea-aw-form" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="conversation_id" value="0">
            <label class="agrea-aw-attach" title="Send a photo of a plant" for="agrea-aw-image">
                <span aria-hidden="true">📷</span>
                <input type="file" id="agrea-aw-image" name="image" accept="image/jpeg,image/png,image/webp" hidden>
            </label>
            <input type="text" name="message" maxlength="1000" placeholder="Ask something…" aria-label="Ask the assistant" autocomplete="off">
            <button type="button" class="agrea-aw-voice" id="agrea-aw-voice" aria-pressed="false" aria-label="Read answers out loud" title="Read answers out loud">🔊</button>
            <button type="submit" aria-label="Send">➤</button>
        </form>
        <p class="agrea-aw-note" id="agrea-aw-photo-note" hidden></p>
    </section>
</div>
<script src="assets/js/assistant-widget.js?v=<?= filemtime(__DIR__ . "/../../assets/js/assistant-widget.js") ?>" defer></script>
