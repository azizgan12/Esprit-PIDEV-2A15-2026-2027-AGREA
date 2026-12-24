-- AGREA — Plant Doctor treatment reminders.
-- One row per scheduled follow-up for a diagnosis. sent_at is NULL until the
-- reminder has been delivered (browser, SMS or Telegram); a repeated run of the
-- reminder script only picks up rows that are still due.

CREATE TABLE IF NOT EXISTS plant_reminders (
    reminder_id INT NOT NULL AUTO_INCREMENT,
    scan_id     INT NOT NULL,
    user_id     INT NOT NULL,
    due_at      DATETIME NOT NULL,
    title       VARCHAR(150) NOT NULL,
    body        VARCHAR(500) NOT NULL,
    sent_at     DATETIME NULL DEFAULT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reminder_id),
    KEY idx_plant_reminders_due (sent_at, due_at),
    KEY idx_plant_reminders_user (user_id, due_at),
    KEY idx_plant_reminders_scan (scan_id),
    CONSTRAINT fk_plant_reminders_scan
        FOREIGN KEY (scan_id) REFERENCES plant_scans (scan_id) ON DELETE CASCADE,
    CONSTRAINT fk_plant_reminders_user
        FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
