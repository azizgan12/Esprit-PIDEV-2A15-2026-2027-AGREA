<?php require_once __DIR__ . "/../shared/community_helpers.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= cm_e(mb_strimwidth(trim((string)$post["content"]), 0, 70, "…")) ?> - Community - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<?php
$postId = (int)$post["post_id"];
$category = (string)$post["category"];
$score = (int)$post["like_count"] - (int)($post["downvotes"] ?? 0);
$isOwner = (int)$post["user_id"] === $currentUserId;
$canDelete = $isOwner || $isAdmin;
?>
<main class="admin-container community-page ig-feed rd-post-page">
    <p class="rd-back"><a href="index.php?action=community">← Back to community</a></p>

    <?php if ($flash): ?>
        <div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= cm_e($flash[1]) ?></div>
    <?php endif; ?>

    <div class="com-layout rd-post-layout">
        <div class="rd-post-main">
            <article class="post-card rd-card rd-single" id="post-<?= $postId ?>">
                <div class="rd-vote" data-vote-box data-post-id="<?= $postId ?>">
                    <form method="post" action="index.php?action=votePost" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="vote" value="up">
                        <input type="hidden" name="return" value="post">
                        <button type="submit" class="rd-arrow rd-up<?= $post["liked"] ? " is-on" : "" ?>" aria-label="Upvote" aria-pressed="<?= $post["liked"] ? "true" : "false" ?>">▲</button>
                    </form>
                    <span class="rd-score" data-score><?= $score ?></span>
                    <form method="post" action="index.php?action=votePost" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="vote" value="down">
                        <input type="hidden" name="return" value="post">
                        <button type="submit" class="rd-arrow rd-down<?= !empty($post["disliked"]) ? " is-on" : "" ?>" aria-label="Downvote" aria-pressed="<?= !empty($post["disliked"]) ? "true" : "false" ?>">▼</button>
                    </form>
                </div>

                <div class="rd-main">
                    <header class="post-head">
                        <?= cm_avatar($post) ?>
                        <div class="post-author">
                            <strong data-no-translate><?= cm_e($post["name"]) ?></strong>
                            <span class="role"><?= cm_e(ucfirst($post["role"])) ?></span>
                            <small>
                                <?= cm_e(cm_time_ago($post["age_seconds"], $post["created_at"])) ?>
                                <?php if (!empty($post["updated_at"])): ?> · edited<?php endif; ?>
                            </small>
                        </div>
                        <a class="post-category rd-sub" href="index.php?action=community&amp;category=<?= urlencode($category) ?>"><?= cm_e($categories[$category] ?? ucfirst($category)) ?></a>
                    </header>

                    <?php if ($post["pinned"]): ?><span class="featured-label">✦ Featured by AGREA</span><?php endif; ?>

                    <?php if ($post["video_mime"]): ?>
                        <div class="ig-media"><?php if ($post["video_mime"] === "image/gif"): ?><img class="farm-video community-gif" loading="lazy" src="index.php?action=communityVideo&amp;id=<?= $postId ?>" alt="Animated community attachment"><?php else: ?><video class="farm-video" controls playsinline preload="metadata" src="index.php?action=communityVideo&amp;id=<?= $postId ?>"></video><?php endif; ?></div>
                    <?php endif; ?>
                    <p class="post-content rd-full" data-no-translate><?= nl2br(cm_e($post["content"])) ?></p>

                    <div class="post-actions rd-actions">
                        <a class="rd-action" href="#comments">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <?= (int)$post["comment_count"] ?> comment<?= (int)$post["comment_count"] === 1 ? "" : "s" ?>
                        </a>
                        <?php if ($canDelete): ?>
                            <div class="post-owner-actions">
                                <?php if ($isOwner): ?>
                                    <a href="index.php?action=editPost&amp;id=<?= $postId ?>">Edit</a>
                                <?php endif; ?>
                                <form method="post" action="index.php?action=deletePost" onsubmit="return confirm('Delete this post and its comments?')" novalidate>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="post_id" value="<?= $postId ?>">
                                    <button class="text-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </article>

            <section class="rd-comments" id="comments">
                <h2><?= count($comments) ?> comment<?= count($comments) === 1 ? "" : "s" ?></h2>

                <?php if (!$comments): ?>
                    <p class="form-hint">No comment yet. Start the conversation.</p>
                <?php endif; ?>

                <?php foreach ($comments as $comment):
                    $canDeleteComment = $isAdmin || (int)$comment["user_id"] === $currentUserId || $isOwner;
                ?>
                    <div class="comment rd-comment">
                        <?= cm_avatar($comment, "avatar avatar-sm") ?>
                        <div class="comment-body">
                            <div class="comment-meta">
                                <strong data-no-translate><?= cm_e($comment["name"]) ?></strong>
                                <span class="role"><?= cm_e(ucfirst($comment["role"])) ?></span>
                                <small><?= cm_e(cm_time_ago($comment["age_seconds"], $comment["created_at"])) ?></small>
                            </div>
                            <p data-no-translate><?= nl2br(cm_e($comment["content"])) ?></p>
                            <button type="button" class="rd-clike<?= !empty($comment["liked"]) ? " is-on" : "" ?>" data-comment-like="<?= (int)$comment["comment_id"] ?>" aria-pressed="<?= !empty($comment["liked"]) ? "true" : "false" ?>">
                                <span aria-hidden="true">▲</span> <span class="rd-clike-count"><?= (int)($comment["like_count"] ?? 0) ?></span>
                            </button>
                        </div>
                        <?php if ($canDeleteComment): ?>
                            <form method="post" action="index.php?action=deleteComment" onsubmit="return confirm('Delete this comment?')" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="comment_id" value="<?= (int)$comment["comment_id"] ?>">
                                <input type="hidden" name="return_post" value="<?= $postId ?>">
                                <button class="text-danger" type="submit" aria-label="Delete comment">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <form class="comment-form rd-reply" method="post" action="index.php?action=addComment" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_id" value="<?= $postId ?>">
                    <input type="hidden" name="return_post" value="<?= $postId ?>">
                    <input type="text" name="content" placeholder="Write a comment…" aria-label="Write a comment" data-rules="required|maxlen:1000">
                    <button class="primary-action" type="submit">Send</button>
                </form>
            </section>
        </div>

        <aside class="com-side com-side-right" aria-label="Related posts">
            <div class="com-side-card">
                <h3>More in <?= cm_e($categories[$category] ?? ucfirst($category)) ?></h3>
                <?php if (!$related): ?>
                    <p class="form-hint">No other post in this community yet.</p>
                <?php else: ?>
                    <ul class="rd-related">
                        <?php foreach ($related as $item): ?>
                            <li>
                                <a href="index.php?action=post&amp;id=<?= (int)$item["post_id"] ?>"><?= cm_e(mb_strimwidth(trim((string)$item["content"]), 0, 70, "…")) ?></a>
                                <span><?= (int)$item["like_count"] ?> votes · <?= (int)$item["comment_count"] ?> comments</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="com-side-card com-side-tip">
                <strong>How voting works</strong>
                <span>Upvote the posts that helped you — the Top tab shows the most upvoted advice first.</span>
            </div>
        </aside>
    </div>
</main>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/community.js?v=<?= filemtime(__DIR__ . "/../../assets/js/community.js") ?>" defer></script>
</body>
</html>
