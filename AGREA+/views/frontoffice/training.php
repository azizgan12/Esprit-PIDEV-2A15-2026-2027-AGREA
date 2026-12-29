<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Farmer Training - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Farmer Training</h2><p>Study practical farming material, then request an administrator to review your completion.</p></div>
    </div>
    <?php if ($flash): ?><div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= htmlspecialchars($flash[1], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if (($_SESSION["role"] ?? "") === "farmer"): ?>
        <div class="success" role="status">Your account is already registered as a farmer. You can still take these courses.</div>
    <?php endif; ?>

    <?php if (!$courses): ?>
        <div class="empty-state"><h3>No active courses</h3><p>The training team has not published a course yet.</p></div>
    <?php else: ?>
        <?php foreach ($courses as $course): ?>
            <article class="farm-card training-card">
                <div class="dashboard-heading">
                    <div><h3 data-no-translate><?= htmlspecialchars($course["title"], ENT_QUOTES, "UTF-8") ?></h3><p><?= htmlspecialchars((string)$course["duration_hours"], ENT_QUOTES, "UTF-8") ?> learning hours</p></div>
                    <?php if (!empty($course["enrollment_status"])): ?>
                        <span class="role-badge"><?= htmlspecialchars(ucfirst(str_replace("_", " ", $course["enrollment_status"])), ENT_QUOTES, "UTF-8") ?></span>
                    <?php endif; ?>
                </div>
                <p data-no-translate><?= nl2br(htmlspecialchars($course["summary"], ENT_QUOTES, "UTF-8")) ?></p>
                <details>
                    <summary>Course material</summary>
                    <div class="training-curriculum" data-no-translate><?= nl2br(htmlspecialchars($course["curriculum"], ENT_QUOTES, "UTF-8")) ?></div>
                </details>

                <?php if (empty($course["enrollment_status"])): ?>
                    <form method="post" action="<?= htmlspecialchars(Paginator::keep("training"), ENT_QUOTES, "UTF-8") ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="operation" value="enroll">
                        <input type="hidden" name="course_id" value="<?= (int)$course["course_id"] ?>">
                        <button type="submit" class="primary-action">Enroll</button>
                    </form>
                <?php elseif ($course["enrollment_status"] === "enrolled"): ?>
                    <form method="post" action="<?= htmlspecialchars(Paginator::keep("training"), ENT_QUOTES, "UTF-8") ?>" onsubmit="return confirm('Have you completed the course material and are ready for a review?')" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="operation" value="request_completion">
                        <input type="hidden" name="course_id" value="<?= (int)$course["course_id"] ?>">
                        <button type="submit" class="primary-action">Request completion review</button>
                    </form>
                <?php elseif ($course["enrollment_status"] === "completion_requested"): ?>
                    <p>Your completion request is waiting for administrator review.</p>
                <?php else: ?>
                    <p>Course completed and reviewed.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?= $pager->links() ?>
        <?php endif; ?>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
