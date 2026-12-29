<?php require_once __DIR__ . "/../shared/community_helpers.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Community - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container community-page ig-feed">
    <h1 class="ig-hidden-title">Community</h1>
    <?php if ($announcement !== ""): ?>
        <div class="success" role="status" data-no-translate><?= nl2br(cm_e($announcement)) ?></div>
    <?php endif; ?>

    <?php if ($flash): ?>
        <div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= cm_e($flash[1]) ?></div>
    <?php endif; ?>

    <?php if (!$tablesReady): ?>
        <div class="error" role="status">The community is almost ready. Apply <code>database/schema.sql</code> to enable posts, comments and likes.</div>
    <?php else: ?>

    <?php $storyIcons = ["general" => "🌿", "question" => "❓", "advice" => "💡", "market" => "🛒", "pests" => "🐛", "water" => "💧"]; ?>
    <nav class="ig-stories" aria-label="Filter by category">
        <a class="<?= $category === "" ? "active" : "" ?>" href="index.php?action=community"><span class="ig-ring" aria-hidden="true"><i>🌍</i></span><span>All</span></a>
        <?php foreach ($categories as $key => $label): ?>
            <a class="<?= $category === $key ? "active" : "" ?>" href="index.php?action=community&amp;category=<?= urlencode($key) ?>"><span class="ig-ring" aria-hidden="true"><i><?= $storyIcons[$key] ?? "🌱" ?></i></span><span><?= cm_e($label) ?></span></a>
        <?php endforeach; ?>
    </nav>

    

    <div class="com-layout">
        <aside class="com-side com-side-left" aria-label="Communities">
            <div class="com-side-card">
                <h3>Communities</h3>
                <a class="com-community<?= $category === "" ? " is-active" : "" ?>" href="index.php?action=community&amp;sort=<?= urlencode($sort) ?>">
                    <span class="com-community-icon" aria-hidden="true">🌍</span>
                    <span class="com-community-name">All posts</span>
                    <span class="com-community-count"><?= (int)$total ?></span>
                </a>
                <?php foreach ($categories as $key => $label): ?>
                    <a class="com-community<?= $category === $key ? " is-active" : "" ?>" href="index.php?action=community&amp;category=<?= urlencode($key) ?>&amp;sort=<?= urlencode($sort) ?>">
                        <span class="com-community-icon" aria-hidden="true"><?= $storyIcons[$key] ?? "🌱" ?></span>
                        <span class="com-community-name"><?= cm_e($label) ?></span>
                        <span class="com-community-count"><?= (int)($categoryCounts[$key] ?? 0) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="com-side-card com-side-tip">
                <strong>House rules</strong>
                <span>Be useful, stay kind, no spam. Posts are visible to every AGREA member.</span>
            </div>
        </aside>

        <div class="com-main">

    <form class="post-composer rd-composer" enctype="multipart/form-data" method="post" action="index.php?action=createPost" novalidate>
        <?= csrf_field() ?>
        <?= cm_avatar(["name" => $_SESSION["name"] ?? "?"], "avatar") ?>
        <div class="composer-body">
            <textarea name="content" rows="2" data-counter="composer-count"
                      placeholder="What's happening on your farm, <?= cm_e(explode(" ", $_SESSION["name"] ?? "")[0]) ?>?" data-rules="required|maxlen:2000"></textarea>
            <div class="composer-bar rd-composer-bar">
                <label class="rd-file-btn" title="Add a photo, GIF or video (max 12 MB)">
                    <input type="file" name="video" accept="video/mp4,video/webm,image/gif" data-rules="filemb:12">
                    <span aria-hidden="true">📎</span><span>Photo / GIF / video</span>
                </label>
                <select name="category" class="rd-compose-cat" aria-label="Community">
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?= cm_e($key) ?>"><?= cm_e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="char-count"><span id="composer-count">0</span>/2000</span>
                <button class="rd-publish" type="submit">Post</button>
            </div>
            <div class="rd-file-preview" id="composer-preview"></div>
        </div>
    </form>

    <nav class="com-sort" aria-label="Sort posts">
        <?php
        $sortBase = "index.php?action=community" . ($category !== "" ? "&amp;category=" . urlencode($category) : "");
        foreach (["new" => "New", "top" => "Top", "discussed" => "Discussed"] as $sortKey => $sortLabel):
        ?>
            <a class="<?= $sort === $sortKey ? "is-active" : "" ?>" href="<?= $sortBase ?>&amp;sort=<?= $sortKey ?>"><?= $sortLabel ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$posts): ?>
        <div class="empty-state">
            <h3>No posts yet</h3>
            <p><?= $category === "" ? "Be the first to start a conversation." : "Nothing in this category yet. Write the first post." ?></p>
        </div>
    <?php endif; ?>

    <div class="com-feed" id="com-feed" data-feed>
        <?php require __DIR__ . "/_post_items.php"; ?>
    </div>
    <?php if ($pages > 1):
        $loadBase = "index.php?action=community" . ($category !== "" ? "&amp;category=" . urlencode($category) : "") . ($sort !== "new" ? "&amp;sort=" . urlencode($sort) : "");
    ?>
        <div class="rd-load-more" id="rd-load-more" data-page="<?= (int)$page ?>" data-pages="<?= (int)$pages ?>" data-category="<?= cm_e($category) ?>" data-sort="<?= cm_e($sort) ?>">
            <a class="rd-load-btn" href="<?= $loadBase ?>&amp;page=<?= (int)($page + 1) ?>">Load more posts</a>
        </div>
    <?php endif; ?>

    </div>

        <aside class="com-side com-side-right" aria-label="Community highlights">
            <div class="com-side-card">
                <h3>Top members</h3>
                <?php if (!$topMembers): ?>
                    <p class="form-hint">The first posts will show up here.</p>
                <?php else: ?>
                    <?php foreach ($topMembers as $member): ?>
                        <div class="com-member">
                            <?= cm_avatar($member, "avatar") ?>
                            <span class="com-member-name"><?= cm_e($member["name"]) ?></span>
                            <span class="com-member-meta"><?= (int)$member["posts"] ?> post<?= (int)$member["posts"] === 1 ? "" : "s" ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="com-side-card com-side-tip">
                <strong>Like Reddit, but for your farm</strong>
                <span>Sort by Top to see what helped the most, or Discussed to find active conversations.</span>
            </div>
        </aside>
    </div>
    <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/pager.js?v=<?= filemtime(__DIR__ . "/../../assets/js/pager.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/community.js?v=<?= filemtime(__DIR__ . "/../../assets/js/community.js") ?>" defer></script>
</body>
</html>
