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
            <div class="com-side-card">
                <a class="com-community<?= (($_GET["action"] ?? "") === "savedPosts") ? " is-active" : "" ?>" href="index.php?action=savedPosts">
                    <span class="com-community-icon" aria-hidden="true">🔖</span>
                    <span class="com-community-name">Saved posts</span>
                </a>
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

    <div class="rd-toolbar">
        <nav class="com-sort" aria-label="Sort posts">
            <?php
            $sortBase = "index.php?action=community" . ($category !== "" ? "&amp;category=" . urlencode($category) : "") . ($q !== "" ? "&amp;q=" . urlencode($q) : "");
            foreach (["hot" => "🔥 Hot", "new" => "New", "top" => "Top", "discussed" => "Discussed"] as $sortKey => $sortLabel):
            ?>
                <a class="<?= $sort === $sortKey ? "is-active" : "" ?>" href="<?= $sortBase ?>&amp;sort=<?= $sortKey ?>"><?= $sortLabel ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="rd-search" method="get" action="index.php" role="search">
            <input type="hidden" name="action" value="community">
            <?php if ($category !== ""): ?><input type="hidden" name="category" value="<?= cm_e($category) ?>"><?php endif; ?>
            <input type="hidden" name="sort" value="<?= cm_e($sort) ?>">
            <input type="search" name="q" value="<?= cm_e($q) ?>" placeholder="Search posts, comments, people…" aria-label="Search the community">
            <button type="submit" aria-label="Search">🔍</button>
        </form>
    </div>
    <?php if ($q !== ""): ?>
        <p class="rd-search-info">Results for <strong>“<?= cm_e($q) ?>”</strong> · <?= (int)$total ?> post<?= (int)$total === 1 ? "" : "s" ?> · <a href="index.php?action=community<?= $category !== "" ? "&amp;category=" . urlencode($category) : "" ?>">clear</a></p>
    <?php endif; ?>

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
        $loadBase = "index.php?action=community" . ($category !== "" ? "&amp;category=" . urlencode($category) : "") . ($sort !== "hot" ? "&amp;sort=" . urlencode($sort) : "") . ($q !== "" ? "&amp;q=" . urlencode($q) : "");
    ?>
        <div class="rd-load-more" id="rd-load-more" data-page="<?= (int)$page ?>" data-pages="<?= (int)$pages ?>" data-category="<?= cm_e($category) ?>" data-sort="<?= cm_e($sort) ?>" data-q="<?= cm_e($q) ?>">
            <a class="rd-load-btn" href="<?= $loadBase ?>&amp;page=<?= (int)($page + 1) ?>">Load more posts</a>
        </div>
    <?php endif; ?>

    </div>

        <aside class="com-side com-side-right" aria-label="Community highlights">
            <div class="com-side-card rd-trending">
                <h3>🔥 Trending this week</h3>
                <?php if (!$trending): ?>
                    <p class="form-hint">Nothing trending yet.</p>
                <?php else: ?>
                    <ol class="rd-trending-list">
                        <?php foreach ($trending as $item): ?>
                            <li>
                                <a href="index.php?action=post&amp;id=<?= (int)$item["post_id"] ?>"><?= cm_e(mb_strimwidth(trim((string)$item["content"]), 0, 64, "…")) ?></a>
                                <span><?= (int)$item["score"] ?> votes · <?= (int)$item["comments"] ?> comments</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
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
