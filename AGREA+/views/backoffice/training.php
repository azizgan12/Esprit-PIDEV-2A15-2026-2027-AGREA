<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Training Management - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body>
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading">
        <div><h2>Training Management</h2><p>Create practical courses, manage enrollment, and approve learners who complete training.</p></div>
        <span class="role-badge">Administrator</span>
    </div>
    <?php if ($flash): ?><div class="<?= $flash[0] === "success" ? "success" : "error" ?>" role="status"><?= htmlspecialchars($flash[1], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

    <section class="dashboard-section">
        <h2>Create a course</h2>
        <form method="post" action="<?= htmlspecialchars(Paginator::keep("adminTraining"), ENT_QUOTES, "UTF-8") ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="operation" value="create_course">
            <label for="new-title">Title</label>
            <input id="new-title" name="title" type="text" data-rules="required|maxlen:160">
            <label for="new-summary">Summary</label>
            <textarea id="new-summary" name="summary" rows="2" data-rules="required|maxlen:1000"></textarea>
            <label for="new-curriculum">Learning material</label>
            <textarea id="new-curriculum" name="curriculum" rows="8" data-rules="required|maxlen:30000"></textarea>
            <label for="new-duration">Duration in hours</label>
            <input id="new-duration" name="duration_hours" type="text" inputmode="decimal" value="4" data-rules="required|number|min:0.5|max:500">
            <button type="submit" class="primary-action">Create course</button>
        </form>
    </section>

    <section class="dashboard-section">
        <h2>Courses</h2>
        <?php foreach ($courses as $course): ?>
            <article class="farm-card training-card">
                <div class="dashboard-heading">
                    <div><h3 data-no-translate><?= htmlspecialchars($course["title"], ENT_QUOTES, "UTF-8") ?></h3><p><?= (int)$course["enrollment_count"] ?> enrollment(s) · <?= (int)$course["is_active"] ? "Published" : "Paused" ?></p></div>
                    <form method="post" action="<?= htmlspecialchars(Paginator::keep("adminTraining"), ENT_QUOTES, "UTF-8") ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="operation" value="toggle_course">
                        <input type="hidden" name="course_id" value="<?= (int)$course["course_id"] ?>">
                        <input type="hidden" name="is_active" value="<?= (int)$course["is_active"] ? "0" : "1" ?>">
                        <button type="submit" class="primary-action"><?= (int)$course["is_active"] ? "Pause course" : "Publish course" ?></button>
                    </form>
                </div>
                <form method="post" action="<?= htmlspecialchars(Paginator::keep("adminTraining"), ENT_QUOTES, "UTF-8") ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="operation" value="update_course">
                    <input type="hidden" name="course_id" value="<?= (int)$course["course_id"] ?>">
                    <label for="title-<?= (int)$course["course_id"] ?>">Title</label>
                    <input id="title-<?= (int)$course["course_id"] ?>" name="title" type="text" value="<?= htmlspecialchars($course["title"], ENT_QUOTES, "UTF-8") ?>" data-rules="required|maxlen:160">
                    <label for="summary-<?= (int)$course["course_id"] ?>">Summary</label>
                    <textarea id="summary-<?= (int)$course["course_id"] ?>" name="summary" rows="2" data-rules="required|maxlen:1000"><?= htmlspecialchars($course["summary"], ENT_QUOTES, "UTF-8") ?></textarea>
                    <label for="curriculum-<?= (int)$course["course_id"] ?>">Learning material</label>
                    <textarea id="curriculum-<?= (int)$course["course_id"] ?>" name="curriculum" rows="7" data-rules="required|maxlen:30000"><?= htmlspecialchars($course["curriculum"], ENT_QUOTES, "UTF-8") ?></textarea>
                    <label for="duration-<?= (int)$course["course_id"] ?>">Duration in hours</label>
                    <input id="duration-<?= (int)$course["course_id"] ?>" name="duration_hours" type="text" inputmode="decimal" value="<?= htmlspecialchars((string)$course["duration_hours"], ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|min:0.5|max:500">
                    <button type="submit" class="primary-action">Save course</button>
                </form>
            </article>
        <?php endforeach; ?>
        <?= $coursePager->links() ?>
    </section>

    <section class="dashboard-section" id="learners">
        <h2>Learners and completion requests</h2>
        <?php if (!$enrollments): ?>
            <div class="empty-state"><h3>No learners yet</h3><p>Enrollments will appear here.</p></div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="moderation-table">
                    <thead><tr><th>Learner</th><th>Course</th><th>Role</th><th>Status</th><th>Enrolled</th><th>Review</th></tr></thead>
                    <tbody>
                    <?php foreach ($enrollments as $enrollment): ?>
                        <tr>
                            <td><?= htmlspecialchars($enrollment["user_name"], ENT_QUOTES, "UTF-8") ?><br><small><?= htmlspecialchars($enrollment["user_mail"], ENT_QUOTES, "UTF-8") ?></small></td>
                            <td><?= htmlspecialchars($enrollment["course_title"], ENT_QUOTES, "UTF-8") ?></td>
                            <td><?= htmlspecialchars(ucfirst($enrollment["user_role"]), ENT_QUOTES, "UTF-8") ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace("_", " ", $enrollment["status"])), ENT_QUOTES, "UTF-8") ?></td>
                            <td><?= htmlspecialchars($enrollment["created_at"], ENT_QUOTES, "UTF-8") ?></td>
                            <td>
                                <?php if ($enrollment["status"] === "completion_requested"): ?>
                                    <form method="post" action="<?= htmlspecialchars(Paginator::keep("adminTraining"), ENT_QUOTES, "UTF-8") ?>" novalidate>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="operation" value="review_enrollment">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$enrollment["enrollment_id"] ?>">
                                        <button type="submit" name="decision" value="approve" class="primary-action">Approve as farmer</button>
                                        <button type="submit" name="decision" value="decline" class="text-danger">Request more study</button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $enrollPager->links("learners") ?>
        <?php endif; ?>
    </section>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
