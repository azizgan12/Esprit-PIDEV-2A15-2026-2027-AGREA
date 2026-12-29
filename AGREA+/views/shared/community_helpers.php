<?php

if (!function_exists("cm_e")) {
    function cm_e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

// "5 min ago" style label, computed from the age in seconds given by MySQL
if (!function_exists("cm_time_ago")) {
    function cm_time_ago($seconds, $createdAt): string
    {
        $s = max(0, (int)$seconds);
        if ($s < 60) return "just now";
        if ($s < 3600) return floor($s / 60) . " min ago";
        if ($s < 86400) return floor($s / 3600) . " h ago";
        if ($s < 7 * 86400) return floor($s / 86400) . " d ago";
        return date("M j, Y", strtotime((string)$createdAt));
    }
}

if (!function_exists("cm_avatar")) {
    function cm_avatar(array $row, string $class = "avatar"): string
    {
        if (!empty($row["profile_picture"])) {
            return '<span class="' . $class . '"><img src="' . cm_e($row["profile_picture"])
                . '" alt=""></span>';
        }
        $initial = strtoupper(substr((string)($row["name"] ?? "?"), 0, 1));
        return '<span class="' . $class . '">' . cm_e($initial) . '</span>';
    }
}

if (!function_exists("cm_karma_badge")) {
    function cm_karma_badge(int $karma): string
    {
        if ($karma >= 150) return "🏆 Top contributor";
        if ($karma >= 50) return "🌳 Veteran";
        if ($karma >= 10) return "🌿 Contributor";
        return "";
    }
}

if (!function_exists("cm_render_comment")) {
    /**
     * One comment (plus its nested replies), Reddit-style:
     * like button, Reply box, Best answer picker, Delete.
     */
    function cm_render_comment(array $comment, array $repliesByParent, int $depth, array $ctx): string
    {
        $id = (int)$comment["comment_id"];
        $postId = (int)$ctx["post_id"];
        $me = (int)$ctx["me"];
        $isAdmin = !empty($ctx["is_admin"]);
        $isPostOwner = (int)($ctx["post_owner"] ?? 0) === $me;
        $isCommentOwner = (int)$comment["user_id"] === $me;
        $canDelete = $isAdmin || $isCommentOwner || $isPostOwner;
        $isBest = (int)($ctx["best_comment_id"] ?? 0) === $id;
        $canPickBest = $isAdmin || $isPostOwner;
        $karma = (int)($ctx["karma"][(int)$comment["user_id"]] ?? 0);

        $html = '<div class="rd-comment-wrap' . ($depth > 0 ? " is-reply" : "") . '">';
        $html .= '<div class="comment rd-comment' . ($isBest ? " is-best" : "") . '">';
        $html .= cm_avatar($comment, "avatar avatar-sm");
        $html .= '<div class="comment-body">';
        $html .= '<div class="comment-meta"><strong data-no-translate>' . cm_e($comment["name"]) . '</strong>';
        $html .= '<span class="role">' . cm_e(ucfirst($comment["role"])) . '</span>';
        if ($karma > 0) {
            $html .= '<span class="rd-karma" title="Karma">⭐ ' . $karma . '</span>';
            if (cm_karma_badge($karma) !== "") {
                $html .= '<span class="rd-badge">' . cm_e(cm_karma_badge($karma)) . '</span>';
            }
        }
        if ($isBest) {
            $html .= '<span class="rd-best-badge">✓ Best answer</span>';
        }
        $html .= '<small>' . cm_e(cm_time_ago($comment["age_seconds"], $comment["created_at"]));
        if (!empty($comment["updated_at"])) {
            $html .= ' · edited';
        }
        $html .= '</small></div>';
        $html .= '<p data-no-translate>' . nl2br(cm_e($comment["content"])) . '</p>';

        $html .= '<div class="rd-comment-foot">';
        $html .= '<button type="button" class="rd-clike' . (!empty($comment["liked"]) ? " is-on" : "") . '" data-comment-like="' . $id . '" aria-pressed="' . (!empty($comment["liked"]) ? "true" : "false") . '"><span aria-hidden="true">▲</span> <span class="rd-clike-count">' . (int)($comment["like_count"] ?? 0) . '</span></button>';

        if ($depth < 3) {
            $html .= '<details class="rd-reply-details"><summary>Reply</summary>';
            $html .= '<form class="comment-form rd-reply-form" method="post" action="index.php?action=addComment" novalidate>';
            $html .= csrf_field();
            $html .= '<input type="hidden" name="post_id" value="' . $postId . '">';
            $html .= '<input type="hidden" name="parent_id" value="' . $id . '">';
            if (!empty($ctx["return_post"])) {
                $html .= '<input type="hidden" name="return_post" value="' . $postId . '">';
            } else {
                $html .= '<input type="hidden" name="category_filter" value="' . cm_e($ctx["category"] ?? "") . '">';
                $html .= '<input type="hidden" name="page" value="' . (int)($ctx["page"] ?? 1) . '">';
            }
            $html .= '<input type="text" name="content" placeholder="Reply to ' . cm_e($comment["name"]) . '…" aria-label="Reply" data-rules="required|maxlen:1000">';
            $html .= '<button class="primary-action" type="submit">Send</button></form></details>';
        }

        if ($canPickBest) {
            $html .= '<form class="rd-best-form" method="post" action="index.php?action=bestAnswer" novalidate>' . csrf_field()
                . '<input type="hidden" name="post_id" value="' . $postId . '">'
                . '<input type="hidden" name="comment_id" value="' . $id . '">'
                . '<button class="rd-best-btn" type="submit">' . ($isBest ? "Unmark best" : "Best answer") . '</button></form>';
        }

        if ($isCommentOwner) {
            $html .= '<details class="rd-edit-comment"><summary>Edit</summary>';
            $html .= '<form class="comment-form rd-edit-comment-form" method="post" action="index.php?action=editComment" novalidate>';
            $html .= csrf_field();
            $html .= '<input type="hidden" name="comment_id" value="' . $id . '">';
            if (!empty($ctx["return_post"])) {
                $html .= '<input type="hidden" name="return_post" value="' . $postId . '">';
            } else {
                $html .= '<input type="hidden" name="category_filter" value="' . cm_e($ctx["category"] ?? "") . '">';
                $html .= '<input type="hidden" name="page" value="' . (int)($ctx["page"] ?? 1) . '">';
            }
            $html .= '<input type="text" name="content" value="' . cm_e($comment["content"]) . '" aria-label="Edit comment" data-rules="required|maxlen:1000">';
            $html .= '<button class="primary-action" type="submit">Save</button></form></details>';
        }

        if ($canDelete) {
            $html .= '<form method="post" action="index.php?action=deleteComment" onsubmit="return confirm(\'Delete this comment?\')" novalidate>' . csrf_field()
                . '<input type="hidden" name="comment_id" value="' . $id . '">';
            if (!empty($ctx["return_post"])) {
                $html .= '<input type="hidden" name="return_post" value="' . $postId . '">';
            } else {
                $html .= '<input type="hidden" name="category_filter" value="' . cm_e($ctx["category"] ?? "") . '">';
                $html .= '<input type="hidden" name="page" value="' . (int)($ctx["page"] ?? 1) . '">';
            }
            $html .= '<button class="text-danger" type="submit" aria-label="Delete comment">Delete</button></form>';
        }
        $html .= '</div>'; // rd-comment-foot
        $html .= '</div>'; // comment-body
        $html .= '</div>'; // comment

        $children = $repliesByParent[$id] ?? [];
        if ($children) {
            $html .= '<div class="rd-replies">';
            foreach ($children as $child) {
                $html .= cm_render_comment($child, $repliesByParent, $depth + 1, $ctx);
            }
            $html .= '</div>';
        }
        $html .= '</div>'; // wrap
        return $html;
    }
}

if (!function_exists("cm_render_comments")) {
    function cm_render_comments(array $comments, array $ctx): string
    {
        if (!$comments) {
            return "";
        }
        $ids = [];
        foreach ($comments as $comment) {
            $ids[(int)$comment["comment_id"]] = true;
        }
        $byParent = [];
        foreach ($comments as $comment) {
            $parent = (int)($comment["parent_id"] ?? 0);
            if ($parent > 0 && !isset($ids[$parent])) {
                $parent = 0;
            }
            $byParent[$parent][] = $comment;
        }
        $html = "";
        foreach ($byParent[0] ?? [] as $comment) {
            $html .= cm_render_comment($comment, $byParent, 0, $ctx);
        }
        return $html;
    }
}

/** Outline icon for a community category (replaces the old emoji icons). */
function cm_cat_icon(string $key): string
{
    require_once __DIR__ . "/../../config/icons.php";
    $map = [
        "" => "globe",
        "general" => "leaf",
        "question" => "help",
        "advice" => "bulb",
        "market" => "bag",
        "pests" => "bug",
        "water" => "droplet",
        "saved" => "bookmark",
    ];
    return agrea_svg_icon($map[$key] ?? "leaf", "cm-icon");
}
