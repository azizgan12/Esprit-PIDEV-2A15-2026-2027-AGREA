<?php

require_once __DIR__ . "/../config/platform.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Post.php";
require_once __DIR__ . "/../models/Comment.php";

class CommunityController
{
    public const CATEGORIES = [
        "general"  => "General",
        "question" => "Question",
        "advice"   => "Advice",
        "market"   => "Market",
        "pests"    => "Pests & diseases",
        "water"    => "Water & irrigation",
    ];

    private const POST_MAX = 2000;
    private const COMMENT_MAX = 1000;
    private const PER_PAGE = 8;

    private $pdo;

    public function __construct()
    {
        // Community support tables: votes, reactions, comment likes, saves, awards, replies, best answer.
        try {
            require_once __DIR__ . "/../config/database.php";
            $setup = (new Database())->connect();
            $setup->exec("
                CREATE TABLE IF NOT EXISTS post_downvotes (
                    post_id INT NOT NULL,
                    user_id INT NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (post_id, user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $setup->exec("
                CREATE TABLE IF NOT EXISTS comment_likes (
                    comment_id INT NOT NULL,
                    user_id INT NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (comment_id, user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $reactionColumn = $setup->query("SHOW COLUMNS FROM post_likes LIKE 'reaction'")->fetch();
            if (!$reactionColumn) {
                $setup->exec("ALTER TABLE post_likes ADD COLUMN reaction VARCHAR(16) NOT NULL DEFAULT 'like'");
            }
            $setup->exec("
                CREATE TABLE IF NOT EXISTS post_saves (
                    post_id INT NOT NULL,
                    user_id INT NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (post_id, user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $setup->exec("
                CREATE TABLE IF NOT EXISTS post_awards (
                    post_id INT NOT NULL,
                    user_id INT NOT NULL,
                    award VARCHAR(20) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (post_id, user_id, award)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            try {
                $setup->exec("ALTER TABLE comments ADD COLUMN IF NOT EXISTS parent_id INT NULL DEFAULT NULL");
            } catch (Throwable $ignored) {}
            try {
                $setup->exec("ALTER TABLE comments ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL");
            } catch (Throwable $ignored) {}
            try {
                $setup->exec("ALTER TABLE posts ADD COLUMN IF NOT EXISTS best_comment_id INT NULL DEFAULT NULL");
            } catch (Throwable $ignored) {}
        } catch (Throwable $error) {
            error_log("AGREA community setup: " . $error->getMessage());
        }
        $database = new Database();
        $this->pdo = $database->connect();
    }

    /* ---------- helpers ---------- */

    private function requireLogin()
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function requireAdmin()
    {
        if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function isAdmin(): bool
    {
        return ($_SESSION["role"] ?? "") === "admin";
    }

    // Mutating actions are POST-only (the CSRF token is checked in index.php)
    private function requirePostMethod()
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: index.php?action=community");
            exit;
        }
    }

    private function len(string $value): int
    {
        return function_exists("mb_strlen") ? mb_strlen($value, "UTF-8") : strlen($value);
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION["community_flash"] = [$type, $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION["community_flash"] ?? null;
        unset($_SESSION["community_flash"]);
        return $flash;
    }

    private function tablesReady(): bool
    {
        try {
            $count = $this->pdo->query(
                "SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                   AND table_name IN ('posts', 'comments', 'post_likes')"
            )->fetchColumn();
            return (int)$count === 3;
        } catch (PDOException $e) {
            return false;
        }
    }

    // Go back to the feed, keeping the filter and page the user was on
    private function backToFeed(?int $postId = null, bool $openComments = false)
    {
        if (!empty($_POST["return_post"])) {
            header("Location: index.php?action=post&id=" . (int)$_POST["return_post"] . "#comments");
            exit;
        }
        $category = $_POST["category_filter"] ?? "";
        $page = (int)($_POST["page"] ?? 1);

        $url = "index.php?action=community";
        if (isset(self::CATEGORIES[$category])) {
            $url .= "&category=" . urlencode($category);
        }
        if ($page > 1) {
            $url .= "&page=" . $page;
        }
        if ($postId && $openComments) {
            $url .= "&open=" . $postId;
        }
        if ($postId) {
            $url .= "#post-" . $postId;
        }
        header("Location: " . $url);
        exit;
    }

    private function backAfterDelete()
    {
        if (($_POST["from"] ?? "") === "admin" && $this->isAdmin()) {
            header("Location: index.php?action=adminCommunity");
            exit;
        }
        $this->backToFeed();
    }

    private function findPost(int $id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM posts WHERE post_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /* ---------- feed ---------- */

    public function community()
    {
        $this->requireLogin();

        $tablesReady = $this->tablesReady();
        $categories = self::CATEGORIES;
        $flash = $this->pullFlash();
        $posts = [];
        $commentsByPost = [];
        $category = "";
        $page = 1;
        $pages = 1;
        $total = 0;
        $openPost = (int)($_GET["open"] ?? 0);
        $currentUserId = (int)$_SESSION["user_id"];
        $isAdmin = $this->isAdmin();

        $sort = (string)($_GET["sort"] ?? "hot");
        if (!in_array($sort, ["hot", "new", "top", "discussed"], true)) {
            $sort = "hot";
        }
        $q = trim((string)($_GET["q"] ?? ""));
        $categoryCounts = [];
        $topMembers = [];
        $karmaMap = [];
        $trending = [];

        if ($tablesReady) {
            $category = $_GET["category"] ?? "";
            if (!isset($categories[$category])) {
                $category = "";
            }

            $where = "";
            $params = [];
            if ($category !== "") {
                $where = "WHERE p.category = ?";
                $params[] = $category;
            }
            if ($q !== "") {
                $where .= ($where === "" ? " WHERE " : " AND ")
                    . "(p.content LIKE ? OR u.name LIKE ? OR EXISTS (SELECT 1 FROM comments cq WHERE cq.post_id = p.post_id AND cq.content LIKE ?))";
                $like = "%" . $q . "%";
                array_push($params, $like, $like, $like);
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM posts p JOIN users u ON u.user_id = p.user_id $where");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $pages = max(1, (int)ceil($total / self::PER_PAGE));
            $page = min(max(1, (int)($_GET["page"] ?? 1)), $pages);
            // A link to one post opens the page that contains it.
            if ($openPost && !isset($_GET["page"]) && $category === "") {
                $before = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM posts p JOIN posts t ON t.post_id = ?
                     WHERE p.pinned > t.pinned OR (p.pinned = t.pinned AND (p.created_at > t.created_at
                        OR (p.created_at = t.created_at AND p.post_id > t.post_id)))"
                );
                $before->execute([$openPost]);
                $page = min(intdiv((int)$before->fetchColumn(), self::PER_PAGE) + 1, $pages);
            }
            $offset = ($page - 1) * self::PER_PAGE;
            $limit = self::PER_PAGE;

            $sql = "SELECT p.post_id, p.user_id, p.category, p.content, p.pinned, p.video_mime, p.created_at, p.updated_at,
                           p.best_comment_id,
                           TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS age_seconds,
                           u.name, u.role, u.profile_picture,
                           (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id) AS like_count,
                           (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comment_count,
                           (SELECT COUNT(*) FROM post_downvotes d WHERE d.post_id = p.post_id) AS downvotes,
        EXISTS(SELECT 1 FROM post_downvotes d2
                WHERE d2.post_id = p.post_id AND d2.user_id = ?) AS disliked,
        EXISTS(SELECT 1 FROM post_likes l2
                WHERE l2.post_id = p.post_id AND l2.user_id = ?) AS liked
                    FROM posts p
                    JOIN users u ON u.user_id = p.user_id
                    $where
                    ORDER BY " . ($sort === "top"
                        ? "p.pinned DESC, like_count DESC, comment_count DESC, p.created_at DESC"
                        : ($sort === "discussed"
                            ? "p.pinned DESC, comment_count DESC, like_count DESC, p.created_at DESC"
                            : ($sort === "hot"
                                ? "p.pinned DESC, ((like_count - downvotes) / POW(TIMESTAMPDIFF(HOUR, p.created_at, NOW()) + 2, 1.5)) DESC, p.created_at DESC"
                                : "p.pinned DESC, p.created_at DESC, p.post_id DESC"))) . "
                    LIMIT $limit OFFSET $offset";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_merge([$currentUserId, $currentUserId], $params));
            $posts = $stmt->fetchAll();

            foreach ($this->pdo->query("SELECT category, COUNT(*) AS c FROM posts GROUP BY category")->fetchAll() as $row) {
                $categoryCounts[$row["category"]] = (int)$row["c"];
            }
            $communityStats = [
                "posts" => (int)$this->pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn(),
                "comments" => (int)$this->pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn(),
                "members" => (int)$this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            ];
            $topMembers = $this->pdo->query("
                SELECT u.name, u.role, u.profile_picture, COUNT(p.post_id) AS posts,
                       (SELECT COUNT(*) FROM post_likes l JOIN posts pp ON pp.post_id = l.post_id WHERE pp.user_id = u.user_id) AS likes
                FROM users u JOIN posts p ON p.user_id = u.user_id
                GROUP BY u.user_id, u.name, u.role, u.profile_picture
                ORDER BY posts DESC, likes DESC LIMIT 5
            ")->fetchAll();

            if ($posts) {
                $ids = array_map(static fn($p) => (int)$p["post_id"], $posts);
                $in = implode(",", array_fill(0, count($ids), "?"));
                $cStmt = $this->pdo->prepare(
                    "SELECT c.comment_id, c.post_id, c.user_id, c.content, c.created_at, c.updated_at,
                            c.parent_id,
                            TIMESTAMPDIFF(SECOND, c.created_at, NOW()) AS age_seconds,
                            u.name, u.role, u.profile_picture,
                            (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.comment_id) AS like_count,
                            EXISTS(SELECT 1 FROM comment_likes cl2 WHERE cl2.comment_id = c.comment_id AND cl2.user_id = ?) AS liked
                     FROM comments c
                     JOIN users u ON u.user_id = c.user_id
                     WHERE c.post_id IN ($in)
                     ORDER BY c.created_at ASC, c.comment_id ASC"
                );
                $cStmt->execute(array_merge([$currentUserId], $ids));
                foreach ($cStmt->fetchAll() as $comment) {
                    $commentsByPost[(int)$comment["post_id"]][] = $comment;
                }
            }

            $savedIds = [];
            $awardsByPost = [];
            $myAwards = [];
            if ($posts) {
                $pageIds = array_map(static fn($p) => (int)$p["post_id"], $posts);
                $inPage = implode(",", array_fill(0, count($pageIds), "?"));

                $savedStmt = $this->pdo->prepare("SELECT post_id FROM post_saves WHERE user_id = ? AND post_id IN ($inPage)");
                $savedStmt->execute(array_merge([$currentUserId], $pageIds));
                foreach ($savedStmt->fetchAll(PDO::FETCH_COLUMN) as $savedId) {
                    $savedIds[(int)$savedId] = true;
                }

                $awardStmt = $this->pdo->prepare("SELECT post_id, award, COUNT(*) AS n FROM post_awards WHERE post_id IN ($inPage) GROUP BY post_id, award");
                $awardStmt->execute($pageIds);
                foreach ($awardStmt->fetchAll() as $row) {
                    $awardsByPost[(int)$row["post_id"]][$row["award"]] = (int)$row["n"];
                }

                $mineStmt = $this->pdo->prepare("SELECT post_id, award FROM post_awards WHERE user_id = ? AND post_id IN ($inPage)");
                $mineStmt->execute(array_merge([$currentUserId], $pageIds));
                foreach ($mineStmt->fetchAll() as $row) {
                    $myAwards[(int)$row["post_id"]][$row["award"]] = true;
                }

                foreach ($posts as &$postRow) {
                    $postRow["saved"] = isset($savedIds[(int)$postRow["post_id"]]);
                    $postRow["awards"] = $awardsByPost[(int)$postRow["post_id"]] ?? [];
                    $postRow["my_awards"] = $myAwards[(int)$postRow["post_id"]] ?? [];
                }
                unset($postRow);

                $authorIds = [];
                foreach ($posts as $postRow) {
                    $authorIds[(int)$postRow["user_id"]] = true;
                }
                foreach ($commentsByPost as $commentList) {
                    foreach ($commentList as $commentRow) {
                        $authorIds[(int)$commentRow["user_id"]] = true;
                    }
                }
                if ($authorIds) {
                    $inAuthors = implode(",", array_fill(0, count($authorIds), "?"));
                    $karmaStmt = $this->pdo->prepare("
                        SELECT u.user_id,
                               (SELECT COUNT(*) FROM post_likes l JOIN posts p ON p.post_id = l.post_id WHERE p.user_id = u.user_id)
                             + (SELECT COUNT(*) FROM comment_likes cl JOIN comments c ON c.comment_id = cl.comment_id WHERE c.user_id = u.user_id)
                             - (SELECT COUNT(*) FROM post_downvotes d JOIN posts p ON p.post_id = d.post_id WHERE p.user_id = u.user_id) AS karma
                        FROM users u WHERE u.user_id IN ($inAuthors)
                    ");
                    $karmaStmt->execute(array_keys($authorIds));
                    foreach ($karmaStmt->fetchAll() as $row) {
                        $karmaMap[(int)$row["user_id"]] = (int)$row["karma"];
                    }
                }
            }

            $trending = $this->pdo->query("
                SELECT p.post_id, p.content, p.category, u.name,
                       ((SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id)
                        - (SELECT COUNT(*) FROM post_downvotes d WHERE d.post_id = p.post_id)) AS score,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comments
                FROM posts p JOIN users u ON u.user_id = p.user_id
                WHERE p.created_at >= NOW() - INTERVAL 7 DAY
                ORDER BY score DESC, comments DESC, p.created_at DESC
                LIMIT 5
            ")->fetchAll();
        }

        if (($_GET["partial"] ?? "") === "feed") {
            require __DIR__ . "/../views/community/_post_items.php";
            exit;
        }

        $announcement = agrea_platform_settings($this->pdo)["announcement"];

        require __DIR__ . "/../views/community/index.php";
    }

    /* ---------- posts ---------- */

    public function createPost()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $content = trim($_POST["content"] ?? "");
        $category = $_POST["category"] ?? "general";

        if (!$this->tablesReady()) {
            $this->flash("error", "The community tables are missing. Apply the community migration first.");
        } elseif ($content === "") {
            $this->flash("error", "Write something before publishing.");
        } elseif ($this->len($content) > self::POST_MAX) {
            $this->flash("error", "A post can contain at most " . self::POST_MAX . " characters.");
        } elseif (!isset(self::CATEGORIES[$category])) {
            $this->flash("error", "Please choose a valid category.");
        } else {
            $file = $_FILES['video'] ?? null;
            $mime = null; $video = null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 12 * 1024 * 1024) {
                    $this->flash('error', 'Media upload failed (maximum 12 MB).'); $this->backToFeed();
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                if (!in_array($mime, ['video/mp4', 'video/webm', 'image/gif'], true)) {
                    $this->flash('error', 'Only MP4, WebM and GIF files are accepted.'); $this->backToFeed();
                }
                $video = file_get_contents($file['tmp_name']);
            }
            $post = new Post((int)$_SESSION["user_id"], $content, $category);
            $stmt = $this->pdo->prepare(
                "INSERT INTO posts (user_id, category, content, video_mime, video_data) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$post->getUserId(), $post->getCategory(), $post->getContent(), $mime, $video]);
            $this->flash("success", "Your post is published.");
        }

        header("Location: index.php?action=community");
        exit;
    }

    // Only the author can edit a post
    public function editPost()
    {
        $this->requireLogin();

        if (!$this->tablesReady()) {
            header("Location: index.php?action=community");
            exit;
        }

        $id = (int)($_GET["id"] ?? $_POST["post_id"] ?? 0);
        $post = $this->findPost($id);

        if (!$post || (int)$post["user_id"] !== (int)$_SESSION["user_id"]) {
            $this->flash("error", "You can only edit your own posts.");
            header("Location: index.php?action=community");
            exit;
        }

        $error = "";
        $categories = self::CATEGORIES;
        $postMax = self::POST_MAX;

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $content = trim($_POST["content"] ?? "");
            $category = $_POST["category"] ?? "";

            if ($content === "") {
                $error = "A post cannot be empty.";
            } elseif ($this->len($content) > self::POST_MAX) {
                $error = "A post can contain at most " . self::POST_MAX . " characters.";
            } elseif (!isset(self::CATEGORIES[$category])) {
                $error = "Please choose a valid category.";
            } else {
                $stmt = $this->pdo->prepare(
                    "UPDATE posts SET content = ?, category = ?, updated_at = NOW()
                     WHERE post_id = ? AND user_id = ?"
                );
                $stmt->execute([$content, $category, $id, (int)$_SESSION["user_id"]]);
                $this->flash("success", "Your post was updated.");
                header("Location: index.php?action=community#post-" . $id);
                exit;
            }

            // Keep what the user typed when validation fails
            $post["content"] = $content;
            $post["category"] = $category;
        }

        require __DIR__ . "/../views/community/edit.php";
    }

    // Author or administrator
    public function deletePost()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $id = (int)($_POST["post_id"] ?? 0);
        $post = $this->findPost($id);

        if (!$post) {
            $this->flash("error", "This post no longer exists.");
        } elseif ((int)$post["user_id"] !== (int)$_SESSION["user_id"] && !$this->isAdmin()) {
            $this->flash("error", "You cannot delete this post.");
        } else {
            $this->pdo->prepare("DELETE FROM posts WHERE post_id = ?")->execute([$id]);
            $this->flash("success", "Post deleted.");
        }

        $this->backAfterDelete();
    }

    /* ---------- likes ---------- */

    /**
     * Reddit-style vote: up / down. Toggling the active vote removes it.
     * Returns JSON when called by the in-page vote buttons.
     */
    public function votePost()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $vote = (string)($_POST["vote"] ?? "");
        $userId = (int)$_SESSION["user_id"];
        $isAjax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

        if (!$this->findPost($postId) || !in_array($vote, ["up", "down"], true)) {
            if ($isAjax) {
                header("Content-Type: application/json; charset=utf-8");
                http_response_code(400);
                echo json_encode(["error" => "This post no longer exists."]);
                exit;
            }
            $this->flash("error", "This post no longer exists.");
            $this->backToFeed();
        }

        $liked = $this->pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = ? AND user_id = ?");
        $liked->execute([$postId, $userId]);
        $hasUp = (int)$liked->fetchColumn() > 0;

        $disliked = $this->pdo->prepare("SELECT COUNT(*) FROM post_downvotes WHERE post_id = ? AND user_id = ?");
        $disliked->execute([$postId, $userId]);
        $hasDown = (int)$disliked->fetchColumn() > 0;

        if ($vote === "up") {
            $this->pdo->prepare("DELETE FROM post_downvotes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
            if ($hasUp) {
                $this->pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
                $hasUp = false;
            } else {
                $this->pdo->prepare("INSERT IGNORE INTO post_likes (post_id, user_id) VALUES (?, ?)")->execute([$postId, $userId]);
                $hasUp = true;
            }
        } else {
            $this->pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
            $hasUp = false;
            if ($hasDown) {
                $this->pdo->prepare("DELETE FROM post_downvotes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
                $hasDown = false;
            } else {
                $this->pdo->prepare("INSERT IGNORE INTO post_downvotes (post_id, user_id) VALUES (?, ?)")->execute([$postId, $userId]);
                $hasDown = true;
            }
        }

        if ($isAjax) {
            $upCount = (int)$this->pdo->query("SELECT COUNT(*) FROM post_likes WHERE post_id = " . (int)$postId)->fetchColumn();
            $downCount = (int)$this->pdo->query("SELECT COUNT(*) FROM post_downvotes WHERE post_id = " . (int)$postId)->fetchColumn();
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode([
                "ok" => true,
                "score" => $upCount - $downCount,
                "liked" => $hasUp,
                "disliked" => $hasDown,
            ]);
            exit;
        }

        if (($_POST["return"] ?? "") === "post") {
            header("Location: index.php?action=post&id=" . $postId);
            exit;
        }
        $this->backToFeed($postId);
    }

    /* ---------- single post page ---------- */

    public function post()
    {
        $this->requireLogin();
        $postId = (int)($_GET["id"] ?? 0);
        $currentUserId = (int)$_SESSION["user_id"];
        $isAdmin = $this->isAdmin();

        $stmt = $this->pdo->prepare("
            SELECT p.post_id, p.user_id, p.category, p.content, p.pinned, p.video_mime, p.created_at, p.updated_at,
                   p.best_comment_id,
                   TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS age_seconds,
                   u.name, u.role, u.profile_picture,
                   (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id) AS like_count,
                   (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comment_count,
        EXISTS(SELECT 1 FROM post_downvotes d2
                WHERE d2.post_id = p.post_id AND d2.user_id = ?) AS disliked,
        EXISTS(SELECT 1 FROM post_likes l2
                WHERE l2.post_id = p.post_id AND l2.user_id = ?) AS liked
            FROM posts p JOIN users u ON u.user_id = p.user_id
            WHERE p.post_id = ?
        ");
        $stmt->execute([$currentUserId, $currentUserId, $postId]);
        $post = $stmt->fetch();

        if (!$post) {
            $this->flash("error", "This post no longer exists.");
            header("Location: index.php?action=community");
            exit;
        }

        $commentsStmt = $this->pdo->prepare("
            SELECT c.comment_id, c.post_id, c.user_id, c.content, c.parent_id, c.created_at, c.updated_at,
                   TIMESTAMPDIFF(SECOND, c.created_at, NOW()) AS age_seconds,
                   u.name, u.role, u.profile_picture,
                   (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.comment_id) AS like_count,
                   EXISTS(SELECT 1 FROM comment_likes cl2 WHERE cl2.comment_id = c.comment_id AND cl2.user_id = ?) AS liked
            FROM comments c JOIN users u ON u.user_id = c.user_id
            WHERE c.post_id = ?
            ORDER BY c.created_at ASC, c.comment_id ASC
        ");
        $commentsStmt->execute([$currentUserId, $postId]);
        $comments = $commentsStmt->fetchAll();

        $karmaMap = [];
        $commentAuthors = [];
        foreach ($comments as $commentRow) {
            $commentAuthors[(int)$commentRow["user_id"]] = true;
        }
        $commentAuthors[(int)$post["user_id"]] = true;
        $inAuthors = implode(",", array_fill(0, count($commentAuthors), "?"));
        $karmaStmt = $this->pdo->prepare("
            SELECT u.user_id,
                   (SELECT COUNT(*) FROM post_likes l JOIN posts p ON p.post_id = l.post_id WHERE p.user_id = u.user_id)
                 + (SELECT COUNT(*) FROM comment_likes cl JOIN comments c ON c.comment_id = cl.comment_id WHERE c.user_id = u.user_id)
                 - (SELECT COUNT(*) FROM post_downvotes d JOIN posts p ON p.post_id = d.post_id WHERE p.user_id = u.user_id) AS karma
            FROM users u WHERE u.user_id IN ($inAuthors)
        ");
        $karmaStmt->execute(array_keys($commentAuthors));
        foreach ($karmaStmt->fetchAll() as $row) {
            $karmaMap[(int)$row["user_id"]] = (int)$row["karma"];
        }

        $awardsByPost = [];
        $myAwards = [];
        $aw = $this->pdo->prepare("SELECT award, COUNT(*) AS n FROM post_awards WHERE post_id = ? GROUP BY award");
        $aw->execute([$postId]);
        foreach ($aw->fetchAll() as $row) {
            $awardsByPost[$row["award"]] = (int)$row["n"];
        }
        $aw = $this->pdo->prepare("SELECT award FROM post_awards WHERE post_id = ? AND user_id = ?");
        $aw->execute([$postId, $currentUserId]);
        foreach ($aw->fetchAll(PDO::FETCH_COLUMN) as $award) {
            $myAwards[$award] = true;
        }
        $sv = $this->pdo->prepare("SELECT COUNT(*) FROM post_saves WHERE post_id = ? AND user_id = ?");
        $sv->execute([$postId, $currentUserId]);
        $post["saved"] = (int)$sv->fetchColumn() > 0;
        $post["awards"] = $awardsByPost;
        $post["my_awards"] = $myAwards;

        $relatedStmt = $this->pdo->prepare("
            SELECT p.post_id, p.content, p.category, u.name,
                   (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id) AS like_count,
                   (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comment_count
            FROM posts p JOIN users u ON u.user_id = p.user_id
            WHERE p.post_id <> ? AND p.category = ?
            ORDER BY p.created_at DESC LIMIT 4
        ");
        $relatedStmt->execute([$postId, $post["category"]]);
        $related = $relatedStmt->fetchAll();

        $categories = self::CATEGORIES;
        $flash = $this->pullFlash();
        $isOwner = (int)$post["user_id"] === $currentUserId;

        require __DIR__ . "/../views/community/post.php";
    }

    /** Reddit-style like on a comment (AJAX or form). */
    public function likeComment()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $commentId = (int)($_POST["comment_id"] ?? 0);
        $userId = (int)$_SESSION["user_id"];
        $isAjax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

        $stmt = $this->pdo->prepare("SELECT comment_id, post_id FROM comments WHERE comment_id = ?");
        $stmt->execute([$commentId]);
        $comment = $stmt->fetch();
        if (!$comment) {
            if ($isAjax) {
                http_response_code(404);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(["error" => "This comment no longer exists."]);
                exit;
            }
            $this->backToFeed();
        }

        $exists = $this->pdo->prepare("SELECT COUNT(*) FROM comment_likes WHERE comment_id = ? AND user_id = ?");
        $exists->execute([$commentId, $userId]);
        $liked = (int)$exists->fetchColumn() > 0;

        if ($liked) {
            $this->pdo->prepare("DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?")->execute([$commentId, $userId]);
            $liked = false;
        } else {
            $this->pdo->prepare("INSERT IGNORE INTO comment_likes (comment_id, user_id) VALUES (?, ?)")->execute([$commentId, $userId]);
            $liked = true;
        }

        if ($isAjax) {
            $count = (int)$this->pdo->query("SELECT COUNT(*) FROM comment_likes WHERE comment_id = " . (int)$commentId)->fetchColumn();
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["ok" => true, "liked" => $liked, "count" => $count]);
            exit;
        }

        if (!empty($_POST["return_post"])) {
            header("Location: index.php?action=post&id=" . (int)$_POST["return_post"] . "#comments");
            exit;
        }
        $this->backToFeed((int)$comment["post_id"], true);
    }

    /** Save / unsave a post (bookmark), AJAX or form. */
    public function savePost()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $userId = (int)$_SESSION["user_id"];
        $isAjax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

        if (!$this->findPost($postId)) {
            if ($isAjax) {
                http_response_code(404);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(["error" => "This post no longer exists."]);
                exit;
            }
            $this->backToFeed();
        }

        $exists = $this->pdo->prepare("SELECT COUNT(*) FROM post_saves WHERE post_id = ? AND user_id = ?");
        $exists->execute([$postId, $userId]);
        $saved = (int)$exists->fetchColumn() > 0;

        if ($saved) {
            $this->pdo->prepare("DELETE FROM post_saves WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
            $saved = false;
        } else {
            $this->pdo->prepare("INSERT IGNORE INTO post_saves (post_id, user_id) VALUES (?, ?)")->execute([$postId, $userId]);
            $saved = true;
        }

        if ($isAjax) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["ok" => true, "saved" => $saved]);
            exit;
        }
        if (!empty($_POST["return_post"])) {
            header("Location: index.php?action=post&id=" . $postId);
            exit;
        }
        $this->backToFeed($postId);
    }

    /** Give or remove an award (helpful / expert / thanks) on a post. */
    public function awardPost()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $award = (string)($_POST["award"] ?? "");
        $userId = (int)$_SESSION["user_id"];
        $allowed = ["helpful", "expert", "thanks"];
        $isAjax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

        if (!$this->findPost($postId) || !in_array($award, $allowed, true)) {
            if ($isAjax) {
                http_response_code(400);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(["error" => "Invalid award."]);
                exit;
            }
            $this->backToFeed();
        }

        $exists = $this->pdo->prepare("SELECT COUNT(*) FROM post_awards WHERE post_id = ? AND user_id = ? AND award = ?");
        $exists->execute([$postId, $userId, $award]);
        if ((int)$exists->fetchColumn() > 0) {
            $this->pdo->prepare("DELETE FROM post_awards WHERE post_id = ? AND user_id = ? AND award = ?")->execute([$postId, $userId, $award]);
        } else {
            $this->pdo->prepare("INSERT IGNORE INTO post_awards (post_id, user_id, award) VALUES (?, ?, ?)")->execute([$postId, $userId, $award]);
        }

        if ($isAjax) {
            $stmt = $this->pdo->prepare("SELECT award, COUNT(*) AS n FROM post_awards WHERE post_id = ? GROUP BY award");
            $stmt->execute([$postId]);
            $counts = [];
            foreach ($stmt->fetchAll() as $row) {
                $counts[$row["award"]] = (int)$row["n"];
            }
            $mine = $this->pdo->prepare("SELECT award FROM post_awards WHERE post_id = ? AND user_id = ?");
            $mine->execute([$postId, $userId]);
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["ok" => true, "counts" => $counts, "mine" => array_values($mine->fetchAll(PDO::FETCH_COLUMN))]);
            exit;
        }
        $this->backToFeed($postId);
    }

    /** Mark (or unmark) the best answer of a post — post owner or admin. */
    public function bestAnswer()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $commentId = (int)($_POST["comment_id"] ?? 0);
        $post = $this->findPost($postId);
        if (!$post) {
            $this->backToFeed();
        }
        if (!$this->isAdmin() && (int)$post["user_id"] !== (int)$_SESSION["user_id"]) {
            $this->flash("error", "Only the author of the post can pick the best answer.");
            header("Location: index.php?action=post&id=" . $postId);
            exit;
        }
        $stmt = $this->pdo->prepare("SELECT comment_id FROM comments WHERE comment_id = ? AND post_id = ?");
        $stmt->execute([$commentId, $postId]);
        if ($stmt->fetchColumn()) {
            if ((int)($post["best_comment_id"] ?? 0) === $commentId) {
                $this->pdo->prepare("UPDATE posts SET best_comment_id = NULL WHERE post_id = ?")->execute([$postId]);
            } else {
                $this->pdo->prepare("UPDATE posts SET best_comment_id = ? WHERE post_id = ?")->execute([$commentId, $postId]);
            }
        }
        header("Location: index.php?action=post&id=" . $postId . "#comments");
        exit;
    }

    /** The posts the user saved. */
    public function savedPosts()
    {
        $this->requireLogin();
        $currentUserId = (int)$_SESSION["user_id"];
        $categories = self::CATEGORIES;
        $isAdmin = $this->isAdmin();
        $posts = [];
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.post_id, p.user_id, p.category, p.content, p.pinned, p.video_mime, p.created_at, p.updated_at,
                       TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS age_seconds,
                       u.name, u.role, u.profile_picture,
                       (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id) AS like_count,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comment_count,
                       (SELECT COUNT(*) FROM post_downvotes d WHERE d.post_id = p.post_id) AS downvotes,
                       EXISTS(SELECT 1 FROM post_likes l2 WHERE l2.post_id = p.post_id AND l2.user_id = ?) AS liked,
                       EXISTS(SELECT 1 FROM post_downvotes d2 WHERE d2.post_id = p.post_id AND d2.user_id = ?) AS disliked,
                       p.best_comment_id
                FROM post_saves s
                JOIN posts p ON p.post_id = s.post_id
                JOIN users u ON u.user_id = p.user_id
                WHERE s.user_id = ?
                ORDER BY s.created_at DESC
            ");
            $stmt->execute([$currentUserId, $currentUserId, $currentUserId]);
            $posts = $stmt->fetchAll();
        } catch (Throwable $error) {
            $posts = [];
        }
        require __DIR__ . "/../views/community/saved.php";
    }

    public function toggleLike()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $userId = (int)$_SESSION["user_id"];
        $reaction = strtolower(trim((string)($_POST["reaction"] ?? "like")));
        $allowedReactions = ["like", "love", "haha", "sad", "angry"];
        $isAjax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "fetch";

        if (!$this->findPost($postId)) {
            if ($isAjax) {
                http_response_code(404);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(["error" => "This post no longer exists."]);
                exit;
            }
            $this->flash("error", "This post no longer exists.");
            $this->backToFeed();
        }

        if (!in_array($reaction, $allowedReactions, true)) {
            if ($isAjax) {
                http_response_code(422);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(["error" => "Choose a valid reaction."]);
                exit;
            }
            $this->flash("error", "Choose a valid reaction.");
            $this->backToFeed($postId);
        }

        $currentStmt = $this->pdo->prepare("SELECT reaction FROM post_likes WHERE post_id = ? AND user_id = ?");
        $currentStmt->execute([$postId, $userId]);
        $currentReaction = $currentStmt->fetchColumn();

        if ($currentReaction === $reaction) {
            $this->pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]);
            $currentReaction = null;
        } else {
            $this->pdo->prepare("
                INSERT INTO post_likes (post_id, user_id, reaction)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)
            ")->execute([$postId, $userId, $reaction]);
            $currentReaction = $reaction;
        }

        if ($isAjax) {
            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = ?");
            $countStmt->execute([$postId]);
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode([
                "ok" => true,
                "reaction" => $currentReaction,
                "count" => (int)$countStmt->fetchColumn(),
            ]);
            exit;
        }

        $this->backToFeed($postId);
    }

    /* ---------- comments ---------- */

    public function addComment()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $postId = (int)($_POST["post_id"] ?? 0);
        $content = trim($_POST["content"] ?? "");
        $parentId = (int)($_POST["parent_id"] ?? 0);
        if ($parentId > 0) {
            $parentStmt = $this->pdo->prepare("SELECT comment_id FROM comments WHERE comment_id = ? AND post_id = ?");
            $parentStmt->execute([$parentId, $postId]);
            if (!$parentStmt->fetchColumn()) {
                $parentId = 0;
            }
        }

        if (!$this->findPost($postId)) {
            $this->flash("error", "This post no longer exists.");
            $this->backToFeed();
        }

        if ($content === "") {
            $this->flash("error", "A comment cannot be empty.");
        } elseif ($this->len($content) > self::COMMENT_MAX) {
            $this->flash("error", "A comment can contain at most " . self::COMMENT_MAX . " characters.");
        } else {
            $comment = new Comment($postId, (int)$_SESSION["user_id"], $content);
            $this->pdo->prepare(
                "INSERT INTO comments (post_id, user_id, content, parent_id) VALUES (?, ?, ?, ?)"
            )->execute([
                $comment->getPostId(),
                $comment->getUserId(),
                $comment->getContent(),
                $parentId > 0 ? $parentId : null,
            ]);
        }

        $this->backToFeed($postId, true);
    }

    // Only the comment author can edit their own comment.
    public function editComment()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $id = (int)($_POST["comment_id"] ?? 0);
        $content = trim($_POST["content"] ?? "");
        $stmt = $this->pdo->prepare("SELECT comment_id, post_id, user_id FROM comments WHERE comment_id = ?");
        $stmt->execute([$id]);
        $comment = $stmt->fetch();

        if (!$comment) {
            $this->flash("error", "This comment no longer exists.");
        } elseif ((int)$comment["user_id"] !== (int)$_SESSION["user_id"]) {
            $this->flash("error", "You can only edit your own comments.");
        } elseif ($content === "") {
            $this->flash("error", "A comment cannot be empty.");
        } elseif ($this->len($content) > self::COMMENT_MAX) {
            $this->flash("error", "A comment can contain at most " . self::COMMENT_MAX . " characters.");
        } else {
            $update = $this->pdo->prepare(
                "UPDATE comments SET content = ?, updated_at = NOW()
                 WHERE comment_id = ? AND user_id = ?"
            );
            $update->execute([$content, $id, (int)$_SESSION["user_id"]]);
            $this->flash("success", "Your comment was updated.");
        }

        $this->backToFeed($comment ? (int)$comment["post_id"] : null, true);
    }

    // Comment author, post author or administrator
    public function deleteComment()
    {
        $this->requireLogin();
        $this->requirePostMethod();

        $id = (int)($_POST["comment_id"] ?? 0);
        $stmt = $this->pdo->prepare(
            "SELECT c.comment_id, c.post_id, c.user_id, p.user_id AS post_owner
             FROM comments c JOIN posts p ON p.post_id = c.post_id
             WHERE c.comment_id = ?"
        );
        $stmt->execute([$id]);
        $comment = $stmt->fetch();

        $me = (int)$_SESSION["user_id"];
        $postId = null;

        if (!$comment) {
            $this->flash("error", "This comment no longer exists.");
        } elseif ((int)$comment["user_id"] !== $me && (int)$comment["post_owner"] !== $me && !$this->isAdmin()) {
            $this->flash("error", "You cannot delete this comment.");
        } else {
            $this->pdo->prepare("DELETE FROM comments WHERE comment_id = ?")->execute([$id]);
            $postId = (int)$comment["post_id"];
        }

        if (($_POST["from"] ?? "") === "admin" && $this->isAdmin()) {
            header("Location: index.php?action=adminCommunity");
            exit;
        }
        $this->backToFeed($postId, $postId !== null);
    }

    public function video(): void
    {
        $this->requireLogin();
        $stmt = $this->pdo->prepare('SELECT video_mime, video_data FROM posts WHERE post_id = ?');
        $stmt->execute([(int)($_GET['id'] ?? 0)]);
        $v = $stmt->fetch();
        if (!$v || !$v['video_data'] || !in_array($v['video_mime'], ['video/mp4','video/webm','image/gif'], true)) { http_response_code(404); return; }
        session_write_close();
        header('Content-Type: '.$v['video_mime']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: '.strlen($v['video_data']));
        echo $v['video_data'];
    }

    public function pinPost(): void
    {
        $this->requireAdmin(); $this->requirePostMethod();
        $this->pdo->prepare('UPDATE posts SET pinned = NOT pinned WHERE post_id = ?')->execute([(int)($_POST['post_id'] ?? 0)]);
        $this->flash('success', 'Featured status updated.');
        header('Location: index.php?action=adminCommunity'); exit;
    }

    /* ---------- administration ---------- */

    public function adminCommunity()
    {
        $this->requireAdmin();

        $tablesReady = $this->tablesReady();
        $flash = $this->pullFlash();
        $categories = self::CATEGORIES;
        $stats = ["posts" => 0, "comments" => 0, "likes" => 0, "authors" => 0];
        $posts = [];
        $comments = [];

        if ($tablesReady) {
            $stats = $this->pdo->query(
                "SELECT (SELECT COUNT(*) FROM posts) AS posts,
                        (SELECT COUNT(*) FROM comments) AS comments,
                        (SELECT COUNT(*) FROM post_likes) AS likes,
                        (SELECT COUNT(DISTINCT user_id) FROM posts) AS authors"
            )->fetch();

            $posts = $this->pdo->query(
                "SELECT p.post_id, p.category, p.content, p.pinned, p.video_mime, p.created_at, u.name,
                        (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.post_id) AS like_count,
                        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id) AS comment_count
                 FROM posts p JOIN users u ON u.user_id = p.user_id
                 ORDER BY p.pinned DESC, p.created_at DESC, p.post_id DESC
"
            )->fetchAll();

            $comments = $this->pdo->query(
                "SELECT c.comment_id, c.post_id, c.content, c.created_at, u.name
                 FROM comments c JOIN users u ON u.user_id = c.user_id
                 ORDER BY c.created_at DESC, c.comment_id DESC
"
            )->fetchAll();
        }

        $postPager = new Paginator(count($posts));
        $posts = $postPager->slice($posts);
        $commentPager = new Paginator(count($comments), "cpage");
        $comments = $commentPager->slice($comments);
        require __DIR__ . "/../views/backoffice/community_admin.php";
    }
}
