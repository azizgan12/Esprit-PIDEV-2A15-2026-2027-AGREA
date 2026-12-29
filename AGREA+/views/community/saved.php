<?php require_once __DIR__ . "/../shared/community_helpers.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Saved posts - Community - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container community-page ig-feed rd-post-page">
    <p class="rd-back"><a href="index.php?action=community">← Back to community</a></p>
    <h1 class="rd-page-title">🔖 Saved posts</h1>

    <?php if (!$posts): ?>
        <div class="empty-state">
            <h3>Nothing saved yet</h3>
            <p>Tap “Save” on any post to find it again here.</p>
            <a class="primary-action" href="index.php?action=community">Browse the community</a>
        </div>
    <?php else: ?>
        <div class="rd-saved-list">
            <?php foreach ($posts as $post): ?>
                <?php
                $postId = (int)$post["post_id"];
                $score = (int)$post["like_count"] - (int)($post["downvotes"] ?? 0);
                $title = function_exists("mb_strimwidth")
                    ? mb_strimwidth(trim((string)$post["content"]), 0, 110, "…")
                    : substr(trim((string)$post["content"]), 0, 110) . "…";
                ?>
                <article class="post-card rd-card rd-saved-card" id="post-<?= $postId ?>">
                    <div class="rd-main">
                        <header class="post-head">
                            <?= cm_avatar($post) ?>
                            <div class="post-author">
                                <strong data-no-translate><?= cm_e($post["name"]) ?></strong>
                                <span class="role"><?= cm_e(ucfirst($post["role"])) ?></span>
                                <small><?= cm_e(cm_time_ago($post["age_seconds"], $post["created_at"])) ?></small>
                            </div>
                            <a class="post-category rd-sub" href="index.php?action=community&amp;category=<?= urlencode($post["category"]) ?>"><?= cm_e($categories[$post["category"]] ?? ucfirst($post["category"])) ?></a>
                        </header>
                        <h3 class="rd-title"><a href="index.php?action=post&amp;id=<?= $postId ?>"><?= cm_e($title) ?></a></h3>
                        <div class="post-actions rd-actions">
                            <span class="rd-action">▲ <?= $score ?> votes</span>
                            <a class="rd-action" href="index.php?action=post&amp;id=<?= $postId ?>#comments"><?= (int)$post["comment_count"] ?> comments</a>
                            <a class="rd-action" href="index.php?action=post&amp;id=<?= $postId ?>">Open post →</a>
                            <button type="button" class="rd-action rd-save is-on" data-save-post="<?= $postId ?>" aria-pressed="true">Saved</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/community.js?v=<?= filemtime(__DIR__ . "/../../assets/js/community.js") ?>" defer></script>
</body>
</html>
