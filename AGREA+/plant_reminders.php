<?php
/**
 * AGREA - Plant Doctor reminder sender (CLI).
 *
 * Run it from Windows Task Scheduler or cron, for example every hour:
 *   "C:\xampp\php\php.exe" "C:\xampp\htdocs\AGREA-final\AGREA+\plant_reminders.php"
 *
 * It sends the reminders that are due (sent_at IS NULL, due_at <= NOW()) to the
 * users that have a phone number, through the driver configured in
 * config/sms.local.php, then marks them as sent. Reminders of users without a
 * phone stay in the app (banner + browser notification in Plant Doctor).
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this from the terminal: php plant_reminders.php\n");
}

require __DIR__ . "/config/sms.php";
require __DIR__ . "/config/database.php";

$pdo = (new database())->connect();

$rows = $pdo->query("
    SELECT r.reminder_id, r.title, r.body, r.due_at, u.phone_number
    FROM plant_reminders r
    JOIN users u ON u.user_id = r.user_id
    WHERE r.sent_at IS NULL
      AND r.due_at <= NOW()
      AND u.phone_number IS NOT NULL
      AND u.phone_number <> ''
    ORDER BY r.due_at
")->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "No reminder to send (" . date("d M Y H:i") . "). Driver: " . agrea_sms_driver() . "\n";
    exit(0);
}

echo "Driver: " . agrea_sms_driver() . " - " . count($rows) . " reminder(s) due\n";

$sent = 0;
foreach ($rows as $row) {
    $message = "AGREA Plant Doctor reminder: " . $row["title"] . ". " . $row["body"]
        . " Open AGREA to see the treatment plan.";

    try {
        agrea_sms_send((string)$row["phone_number"], $message);
        $pdo->prepare("UPDATE plant_reminders SET sent_at = NOW() WHERE reminder_id = ?")
            ->execute([$row["reminder_id"]]);
        $sent++;
        echo "  sent #" . $row["reminder_id"] . " to " . $row["phone_number"] . "\n";
    } catch (Throwable $exception) {
        echo "  FAILED #" . $row["reminder_id"] . ": " . $exception->getMessage() . "\n";
    }
}

echo "Done: " . $sent . " reminder(s) sent.\n";
