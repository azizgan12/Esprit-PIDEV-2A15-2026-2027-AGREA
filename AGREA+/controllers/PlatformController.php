<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/platform.php";
require_once __DIR__ . "/../config/audit.php";

class PlatformController
{
    private $pdo;

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
    }

    private function requireLogin(): void
    {
        if (!isset($_SESSION["user_id"])) {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function requireAdmin(): void
    {
        if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
            http_response_code(403);
            echo "Administrator access required.";
            exit;
        }
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION["platform_flash"] = [$type, $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION["platform_flash"] ?? null;
        unset($_SESSION["platform_flash"]);
        return is_array($flash) ? $flash : null;
    }

    private function inputString(array $input, string $key): string
    {
        return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : "";
    }

    private function inputInt(array $input, string $key): ?int
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $result = filter_var($value, FILTER_VALIDATE_INT);
        return $result === false ? null : (int)$result;
    }

    private function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat("!Y-m-d", $value);
        return $date !== false && $date->format("Y-m-d") === $value;
    }

    private function countAll(string $table): int
    {
        $allowed = [
            "users", "farms", "trees", "posts", "comments", "equipment",
            "plant_scans", "complaints", "training_courses", "training_enrollments",
        ];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException("Unsupported report table.");
        }
        return (int)$this->pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }

    private function countInPeriod(string $table, string $start, string $end): int
    {
        $dateColumns = [
            "users" => "created_at",
            "posts" => "created_at",
            "comments" => "created_at",
            "equipment" => "created_at",
            "plant_scans" => "created_at",
            "complaints" => "created_at",
            "training_enrollments" => "created_at",
        ];
        if (!isset($dateColumns[$table])) {
            throw new InvalidArgumentException("Unsupported activity report table.");
        }

        $column = $dateColumns[$table];
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM `$table`
            WHERE `$column` >= ? AND `$column` < DATE_ADD(?, INTERVAL 1 DAY)
        ");
        $stmt->execute([$start, $end]);
        return (int)$stmt->fetchColumn();
    }

    public function settings(): void
    {
        $this->requireAdmin();
        $error = "";
        $settings = agrea_platform_settings($this->pdo);
        $formValues = $settings;

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $siteName = trim($this->inputString($_POST, "site_name"));
            $supportEmail = trim($this->inputString($_POST, "support_email"));
            $announcement = trim($this->inputString($_POST, "announcement"));
            $formValues = [
                "site_name" => $siteName,
                "support_email" => $supportEmail,
                "registration_open" => $this->inputString($_POST, "registration_open") === "1" ? "1" : "0",
                "announcement" => $announcement,
            ];

            if ($siteName === "" || strlen($siteName) > 80) {
                $error = "Enter a platform name of 1 to 80 characters.";
            } elseif ($supportEmail !== "" && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
                $error = "Enter a valid support email, or leave it blank.";
            } elseif (strlen($announcement) > 2000) {
                $error = "The announcement must be 2,000 characters or fewer.";
            } else {
                $newSettings = [
                    "site_name" => $siteName,
                    "support_email" => $supportEmail,
                    "registration_open" => $this->inputString($_POST, "registration_open") === "1" ? "1" : "0",
                    "announcement" => $announcement,
                ];
                $changedFields = [];
                foreach ($newSettings as $key => $value) {
                    if ((string)($settings[$key] ?? "") !== $value) {
                        $changedFields[] = $key;
                    }
                }

                $this->pdo->beginTransaction();
                try {
                    agrea_save_platform_settings($this->pdo, $newSettings);
                    if ($changedFields) {
                        agrea_record_admin_activity(
                            $this->pdo,
                            "platform_settings_updated",
                            "platform_settings",
                            null,
                            ["fields" => $changedFields]
                        );
                    }
                    $this->pdo->commit();
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $this->flash("success", "Platform settings saved.");
                header("Location: index.php?action=platformSettings");
                exit;
            }
        }

        $flash = $this->pullFlash();
        require __DIR__ . "/../views/backoffice/platform_settings.php";
    }

    public function auditLogs(): void
    {
        $this->requireAdmin();
        $logs = $this->pdo->query("
            SELECT log_id, actor_name, action, entity_type, entity_id,
                   details_json, ip_address, created_at
            FROM admin_audit_logs
            ORDER BY log_id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $pager = new Paginator(count($logs));
        $logs = $pager->slice($logs);
        require __DIR__ . "/../views/backoffice/audit_logs.php";
    }

    public function reports(): void
    {
        $this->requireAdmin();
        $defaultStart = date("Y-m-01");
        $defaultEnd = date("Y-m-d");
        $start = trim($this->inputString($_GET, "start") ?: $defaultStart);
        $end = trim($this->inputString($_GET, "end") ?: $defaultEnd);
        $error = "";

        if (!$this->validDate($start) || !$this->validDate($end) || $start > $end) {
            $error = "Choose a valid date range where the start date is not after the end date.";
            $start = $defaultStart;
            $end = $defaultEnd;
        }

        $totals = [
            "Registered users" => $this->countAll("users"),
            "Farmers" => (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn(),
            "Farms" => $this->countAll("farms"),
            "Tree records" => $this->countAll("trees"),
            "Community posts" => $this->countAll("posts"),
            "Comments" => $this->countAll("comments"),
            "Equipment listings" => $this->countAll("equipment"),
            "Plant Doctor scans" => $this->countAll("plant_scans"),
            "Unresolved complaints" => (int)$this->pdo->query("SELECT COUNT(*) FROM complaints WHERE status <> 'resolved'")->fetchColumn(),
            "Active training courses" => (int)$this->pdo->query("SELECT COUNT(*) FROM training_courses WHERE is_active = 1")->fetchColumn(),
            "Training enrollments" => $this->countAll("training_enrollments"),
            "Approved training completions" => (int)$this->pdo->query("SELECT COUNT(*) FROM training_enrollments WHERE status = 'completed'")->fetchColumn(),
        ];
        $activity = [
            "New user registrations" => $this->countInPeriod("users", $start, $end),
            "Community posts" => $this->countInPeriod("posts", $start, $end),
            "Comments" => $this->countInPeriod("comments", $start, $end),
            "Equipment listings" => $this->countInPeriod("equipment", $start, $end),
            "Plant Doctor scans" => $this->countInPeriod("plant_scans", $start, $end),
            "Complaints received" => $this->countInPeriod("complaints", $start, $end),
            "Training enrollments" => $this->countInPeriod("training_enrollments", $start, $end),
        ];

        if ($this->inputString($_GET, "export") === "csv") {
            header("Content-Type: text/csv; charset=UTF-8");
            header('Content-Disposition: attachment; filename="agrea-report-' . $start . '-to-' . $end . '.csv"');
            $output = fopen("php://output", "wb");
            if ($output === false) {
                throw new RuntimeException("Could not open the report export stream.");
            }
            fputcsv($output, ["AGREA report", $start, $end]);
            fputcsv($output, ["Platform totals", "Count"]);
            foreach ($totals as $label => $count) {
                fputcsv($output, [$label, $count]);
            }
            fputcsv($output, []);
            fputcsv($output, ["Activity in selected period", "Count"]);
            foreach ($activity as $label => $count) {
                fputcsv($output, [$label, $count]);
            }
            fclose($output);
            exit;
        }

        require __DIR__ . "/../views/backoffice/reports.php";
    }

    public function complaints(): void
    {
        $this->requireLogin();
        $error = "";
        $formValues = ["category" => "other", "subject" => "", "message" => ""];

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $category = $this->inputString($_POST, "category");
            $subject = trim($this->inputString($_POST, "subject"));
            $message = trim($this->inputString($_POST, "message"));
            $formValues = ["category" => $category, "subject" => $subject, "message" => $message];
            $categories = ["account", "technical", "equipment", "community", "other"];

            if (!in_array($category, $categories, true)) {
                $error = "Choose a valid complaint category.";
            } elseif (strlen($subject) < 4 || strlen($subject) > 160) {
                $error = "The subject must be between 4 and 160 characters.";
            } elseif (strlen($message) < 10 || strlen($message) > 5000) {
                $error = "The details must be between 10 and 5,000 characters.";
            } else {
                $stmt = $this->pdo->prepare("
                    INSERT INTO complaints (user_id, category, subject, message)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([(int)$_SESSION["user_id"], $category, $subject, $message]);
                $this->flash("success", "Your complaint was sent to the AGREA team.");
                header("Location: index.php?action=complaints");
                exit;
            }
        }

        $stmt = $this->pdo->prepare("
            SELECT complaint_id, category, subject, message, status, admin_reply,
                   created_at, responded_at
            FROM complaints
            WHERE user_id = ?
            ORDER BY created_at DESC, complaint_id DESC
        ");
        $stmt->execute([(int)$_SESSION["user_id"]]);
        $items = $stmt->fetchAll();
        $pager = new Paginator(count($items));
        $items = $pager->slice($items);
        $settings = agrea_platform_settings($this->pdo);
        $flash = $this->pullFlash();
        require __DIR__ . "/../views/frontoffice/complaints.php";
    }

    public function adminComplaints(): void
    {
        $this->requireAdmin();
        $error = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $complaintId = $this->inputInt($_POST, "complaint_id");
            $status = $this->inputString($_POST, "status");
            $reply = trim($this->inputString($_POST, "admin_reply"));
            $statuses = ["open", "in_progress", "resolved"];

            if (!$complaintId || $complaintId < 1) {
                $error = "Select a valid complaint.";
            } elseif (!in_array($status, $statuses, true)) {
                $error = "Choose a valid complaint status.";
            } elseif (strlen($reply) > 5000) {
                $error = "The reply must be 5,000 characters or fewer.";
            } else {
                $check = $this->pdo->prepare("SELECT admin_reply FROM complaints WHERE complaint_id = ?");
                $check->execute([$complaintId]);
                $existing = $check->fetch();
                if (!$existing) {
                    $error = "That complaint no longer exists.";
                } elseif ($status === "resolved" && $reply === "" && trim((string)$existing["admin_reply"]) === "") {
                    $error = "Add a reply before resolving the complaint.";
                } else {
                    if ($reply !== "") {
                        $stmt = $this->pdo->prepare("
                            UPDATE complaints
                            SET status = ?, admin_reply = ?, responded_by = ?, responded_at = NOW()
                            WHERE complaint_id = ?
                        ");
                        $stmt->execute([$status, $reply, (int)$_SESSION["user_id"], $complaintId]);
                    } else {
                        $stmt = $this->pdo->prepare("UPDATE complaints SET status = ? WHERE complaint_id = ?");
                        $stmt->execute([$status, $complaintId]);
                    }
                    $this->flash("success", "Complaint updated.");
                    header("Location: " . Paginator::keep("adminComplaints"));
                    exit;
                }
            }
        }

        $items = $this->pdo->query("
            SELECT c.*, u.name AS user_name, u.mail AS user_mail
            FROM complaints c
            JOIN users u ON u.user_id = c.user_id
            ORDER BY (c.status = 'resolved') ASC, c.created_at DESC
        ")->fetchAll();
        $pager = new Paginator(count($items));
        $items = $pager->slice($items);
        $flash = $this->pullFlash();
        require __DIR__ . "/../views/backoffice/complaints.php";
    }

    public function training(): void
    {
        $this->requireLogin();
        $error = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $operation = $this->inputString($_POST, "operation");
            $courseId = $this->inputInt($_POST, "course_id");

            if (!$courseId || $courseId < 1) {
                $error = "Choose a valid training course.";
            } elseif ($operation === "enroll") {
                $course = $this->pdo->prepare("SELECT course_id FROM training_courses WHERE course_id = ? AND is_active = 1");
                $course->execute([$courseId]);
                if (!$course->fetch()) {
                    $error = "That course is not available for enrollment.";
                } else {
                    $existing = $this->pdo->prepare("
                        SELECT enrollment_id FROM training_enrollments
                        WHERE course_id = ? AND user_id = ?
                    ");
                    $existing->execute([$courseId, (int)$_SESSION["user_id"]]);
                    if ($existing->fetch()) {
                        $error = "You are already enrolled in this course.";
                    } else {
                        $stmt = $this->pdo->prepare("
                            INSERT INTO training_enrollments (course_id, user_id, status)
                            VALUES (?, ?, 'enrolled')
                        ");
                        $stmt->execute([$courseId, (int)$_SESSION["user_id"]]);
                        $this->flash("success", "You are enrolled. Start with the course material below.");
                        header("Location: " . Paginator::keep("training"));
                        exit;
                    }
                }
            } elseif ($operation === "request_completion") {
                $stmt = $this->pdo->prepare("
                    UPDATE training_enrollments e
                    JOIN training_courses c ON c.course_id = e.course_id
                    SET e.status = 'completion_requested', e.requested_at = NOW(),
                        e.reviewed_by = NULL, e.reviewed_at = NULL
                    WHERE e.course_id = ? AND e.user_id = ?
                      AND e.status = 'enrolled'
                ");
                $stmt->execute([$courseId, (int)$_SESSION["user_id"]]);
                if ($stmt->rowCount() !== 1) {
                    $error = "Enroll in this course before requesting completion review.";
                } else {
                    $this->flash("success", "Your completion request was sent for administrator review.");
                    header("Location: " . Paginator::keep("training"));
                    exit;
                }
            } else {
                $error = "Invalid training action.";
            }
        }

        $stmt = $this->pdo->prepare("
            SELECT c.*, e.status AS enrollment_status
            FROM training_courses c
            LEFT JOIN training_enrollments e
              ON e.course_id = c.course_id AND e.user_id = ?
            WHERE c.is_active = 1 OR e.enrollment_id IS NOT NULL
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([(int)$_SESSION["user_id"]]);
        $courses = $stmt->fetchAll();
        $pager = new Paginator(count($courses));
        $courses = $pager->slice($courses);
        $flash = $this->pullFlash();
        require __DIR__ . "/../views/frontoffice/training.php";
    }

    public function adminTraining(): void
    {
        $this->requireAdmin();
        $error = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $operation = $this->inputString($_POST, "operation");

            if ($operation === "create_course" || $operation === "update_course") {
                $courseId = $this->inputInt($_POST, "course_id");
                $title = trim($this->inputString($_POST, "title"));
                $summary = trim($this->inputString($_POST, "summary"));
                $curriculum = trim($this->inputString($_POST, "curriculum"));
                $duration = $this->inputString($_POST, "duration_hours");
                $durationValid = is_numeric($duration) && (float)$duration >= 0.5 && (float)$duration <= 500;

                if ($operation === "update_course" && (!$courseId || $courseId < 1)) {
                    $error = "Select a valid course to update.";
                } elseif ($title === "" || strlen($title) > 160) {
                    $error = "Course title is required and must be 160 characters or fewer.";
                } elseif ($summary === "" || strlen($summary) > 1000) {
                    $error = "Course summary is required and must be 1,000 characters or fewer.";
                } elseif ($curriculum === "" || strlen($curriculum) > 30000) {
                    $error = "Course material is required and must be 30,000 characters or fewer.";
                } elseif (!$durationValid) {
                    $error = "Duration must be between 0.5 and 500 hours.";
                } elseif ($operation === "create_course") {
                    $stmt = $this->pdo->prepare("
                        INSERT INTO training_courses
                            (title, summary, curriculum, duration_hours, created_by)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $title, $summary, $curriculum, (float)$duration, (int)$_SESSION["user_id"]
                    ]);
                    $this->flash("success", "Training course created.");
                    header("Location: " . Paginator::keep("adminTraining"));
                    exit;
                } else {
                    $exists = $this->pdo->prepare("SELECT course_id FROM training_courses WHERE course_id = ?");
                    $exists->execute([$courseId]);
                    if (!$exists->fetch()) {
                        $error = "That course no longer exists.";
                    } else {
                        $stmt = $this->pdo->prepare("
                            UPDATE training_courses
                            SET title = ?, summary = ?, curriculum = ?, duration_hours = ?
                            WHERE course_id = ?
                        ");
                        $stmt->execute([$title, $summary, $curriculum, (float)$duration, $courseId]);
                        $this->flash("success", "Training course updated.");
                        header("Location: " . Paginator::keep("adminTraining"));
                        exit;
                    }
                }
            } elseif ($operation === "toggle_course") {
                $courseId = $this->inputInt($_POST, "course_id");
                $active = $this->inputString($_POST, "is_active") === "1" ? 1 : 0;
                if (!$courseId || $courseId < 1) {
                    $error = "Select a valid course.";
                } else {
                    $stmt = $this->pdo->prepare("UPDATE training_courses SET is_active = ? WHERE course_id = ?");
                    $stmt->execute([$active, $courseId]);
                    if ($stmt->rowCount() === 0) {
                        $check = $this->pdo->prepare("SELECT course_id FROM training_courses WHERE course_id = ?");
                        $check->execute([$courseId]);
                        if (!$check->fetch()) {
                            $error = "That course no longer exists.";
                        } else {
                            $this->flash("success", $active ? "Course published." : "Course paused.");
                            header("Location: " . Paginator::keep("adminTraining"));
                            exit;
                        }
                    } else {
                        $this->flash("success", $active ? "Course published." : "Course paused.");
                        header("Location: " . Paginator::keep("adminTraining"));
                        exit;
                    }
                }
            } elseif ($operation === "review_enrollment") {
                $enrollmentId = $this->inputInt($_POST, "enrollment_id");
                $decision = $this->inputString($_POST, "decision");
                if (!$enrollmentId || $enrollmentId < 1 || !in_array($decision, ["approve", "decline"], true)) {
                    $error = "Choose a valid completion request and decision.";
                } else {
                    $this->pdo->beginTransaction();
                    try {
                        $stmt = $this->pdo->prepare("
                            SELECT enrollment_id, user_id, status
                            FROM training_enrollments
                            WHERE enrollment_id = ?
                            FOR UPDATE
                        ");
                        $stmt->execute([$enrollmentId]);
                        $enrollment = $stmt->fetch();
                        if (!$enrollment || $enrollment["status"] !== "completion_requested") {
                            $this->pdo->rollBack();
                            $error = "That completion request is no longer awaiting review.";
                        } elseif ($decision === "approve") {
                            $update = $this->pdo->prepare("
                                UPDATE training_enrollments
                                SET status = 'completed', reviewed_by = ?, reviewed_at = NOW()
                                WHERE enrollment_id = ?
                            ");
                            $update->execute([(int)$_SESSION["user_id"], $enrollmentId]);
                            $promote = $this->pdo->prepare("
                                UPDATE users SET role = 'farmer'
                                WHERE user_id = ? AND role NOT IN ('farmer', 'admin')
                            ");
                            $promote->execute([(int)$enrollment["user_id"]]);
                            agrea_record_admin_activity(
                                $this->pdo,
                                "training_completion_approved",
                                "training_enrollment",
                                (int)$enrollmentId,
                                [
                                    "learner_id" => (int)$enrollment["user_id"],
                                    "promoted_to_farmer" => $promote->rowCount() > 0,
                                ]
                            );
                            $this->pdo->commit();
                            $this->flash("success", "Completion approved. The learner is now a farmer where applicable.");
                            header("Location: " . Paginator::keep("adminTraining"));
                            exit;
                        } else {
                            $update = $this->pdo->prepare("
                                UPDATE training_enrollments
                                SET status = 'enrolled', requested_at = NULL,
                                    reviewed_by = ?, reviewed_at = NOW()
                                WHERE enrollment_id = ?
                            ");
                            $update->execute([(int)$_SESSION["user_id"], $enrollmentId]);
                            agrea_record_admin_activity(
                                $this->pdo,
                                "training_completion_declined",
                                "training_enrollment",
                                (int)$enrollmentId,
                                ["learner_id" => (int)$enrollment["user_id"]]
                            );
                            $this->pdo->commit();
                            $this->flash("success", "Completion was declined; the learner can continue and request another review.");
                            header("Location: " . Paginator::keep("adminTraining"));
                            exit;
                        }
                    } catch (Throwable $exception) {
                        if ($this->pdo->inTransaction()) {
                            $this->pdo->rollBack();
                        }
                        throw $exception;
                    }
                }
            } else {
                $error = "Invalid training management action.";
            }
        }

        $courses = $this->pdo->query("
            SELECT c.*,
                   (SELECT COUNT(*) FROM training_enrollments e WHERE e.course_id = c.course_id) AS enrollment_count
            FROM training_courses c
            ORDER BY c.created_at DESC
        ")->fetchAll();
        $enrollments = $this->pdo->query("
            SELECT e.enrollment_id, e.status, e.created_at, e.requested_at,
                   c.title AS course_title, u.name AS user_name, u.mail AS user_mail, u.role AS user_role
            FROM training_enrollments e
            JOIN training_courses c ON c.course_id = e.course_id
            JOIN users u ON u.user_id = e.user_id
            ORDER BY (e.status = 'completion_requested') DESC, e.created_at DESC
        ")->fetchAll();
        $coursePager = new Paginator(count($courses));
        $courses = $coursePager->slice($courses);
        $enrollPager = new Paginator(count($enrollments), "epage");
        $enrollments = $enrollPager->slice($enrollments);
        $flash = $this->pullFlash();
        require __DIR__ . "/../views/backoffice/training.php";
    }
}
