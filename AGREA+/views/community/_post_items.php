<?php require_once __DIR__ . "/../shared/community_helpers.php"; ?>
<?php foreach ($posts as $post):
        $postId = (int)$post["post_id"];
        $comments = $commentsByPost[$postId] ?? [];
        $isOwner = (int)$post["user_id"] === $currentUserId;
        $score = (int)$post["like_count"] - (int)($post["downvotes"] ?? 0);
        $plain = trim((string)$post["content"]);
        $isLong = function_exists("mb_strlen") ? mb_strlen($plain) > 110 : strlen($plain) > 110;
        $title = $isLong
            ? (function_exists("mb_strimwidth") ? mb_strimwidth($plain, 0, 110, "…") : substr($plain, 0, 110) . "…")
            : $plain;
    ?>
        <article class="post-card rd-card" id="post-<?= $postId ?>">
            <div class="rd-vote" data-vote-box data-post-id="<?= $postId ?>">
                <form method="post" action="index.php?action=votePost" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_id" value="<?= $postId ?>">
                    <input type="hidden" name="vote" value="up">
                    <button type="submit" class="rd-arrow rd-up<?= $post["liked"] ? " is-on" : "" ?>" aria-label="Upvote" aria-pressed="<?= $post["liked"] ? "true" : "false" ?>">▲</button>
                </form>
                <span class="rd-score" data-score><?= $score ?></span>
                <form method="post" action="index.php?action=votePost" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_id" value="<?= $postId ?>">
                    <input type="hidden" name="vote" value="down">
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
                    <a class="post-category rd-sub" href="index.php?action=community&amp;category=<?= urlencode($post["category"]) ?>"><?= cm_e($categories[$post["category"]] ?? ucfirst($post["category"])) ?></a>
                </header>

                <?php if ($post["pinned"]): ?><span class="featured-label">✦ Featured by AGREA</span><?php endif; ?>

                <h3 class="rd-title">
                    <a href="index.php?action=post&amp;id=<?= $postId ?>"><?= cm_e($title) ?></a>
                </h3>

                <?php if ($post["video_mime"]): ?>
                    <div class="ig-media"><?php if ($post["video_mime"] === "image/gif"): ?><img class="farm-video community-gif" loading="lazy" src="index.php?action=communityVideo&amp;id=<?= $postId ?>" alt="Animated community attachment"><?php else: ?><video class="farm-video" controls playsinline preload="metadata" src="index.php?action=communityVideo&amp;id=<?= $postId ?>"></video><?php endif; ?></div>
                    <p class="post-content ig-caption"><strong data-no-translate><?= cm_e($post["name"]) ?></strong> <span data-no-translate><?= nl2br(cm_e($post["content"])) ?></span></p>
                <?php elseif ($isLong): ?>
                    <p class="post-content ig-text rd-preview" data-no-translate><?= nl2br(cm_e($plain)) ?></p>
                <?php endif; ?>

                <div class="post-actions rd-actions">
                    <a class="rd-action" href="index.php?action=post&amp;id=<?= $postId ?>">Open post →</a>
                    <?php if ($isOwner || $isAdmin): ?>
                        <div class="post-owner-actions">
                            <?php if ($isOwner): ?>
                                <a href="index.php?action=editPost&amp;id=<?= $postId ?>">Edit</a>
                            <?php endif; ?>
                            <form method="post" action="index.php?action=deletePost" onsubmit="return confirm('Delete this post and its comments?')" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="post_id" value="<?= $postId ?>">
                                <input type="hidden" name="category_filter" value="<?= cm_e($category) ?>">
                                <input type="hidden" name="page" value="<?= (int)$page ?>">
                                <button class="text-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <details class="post-comments"<?= $openPost === $postId ? " open" : "" ?>>
                    <summary>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <?= (int)$post["comment_count"] ?> comment<?= (int)$post["comment_count"] === 1 ? "" : "s" ?>
                    </summary>

                    <div data-paginate data-paginate-start="last">
                    <?php foreach ($comments as $comment):
                        $canDeleteComment = $isAdmin
                            || (int)$comment["user_id"] === $currentUserId
                            || $isOwner;
                    ?>
                        <div class="comment">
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
                                    <input type="hidden" name="category_filter" value="<?= cm_e($category) ?>">
                                    <input type="hidden" name="page" value="<?= (int)$page ?>">
                                    <button class="text-danger" type="submit" aria-label="Delete comment">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                <?php endforeach; ?>
                    </div>

                    <form class="comment-form" method="post" action="index.php?action=addComment" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="category_filter" value="<?= cm_e($category) ?>">
                        <input type="hidden" name="page" value="<?= (int)$page ?>">
                        <input type="text" name="content" placeholder="Write a comment…" aria-label="Write a comment" data-rules="required|maxlen:1000">
                        <button class="primary-action" type="submit">Send</button>
                    </form>
                </details>
            </div>
        </article>
    <?php endforeach; ?>