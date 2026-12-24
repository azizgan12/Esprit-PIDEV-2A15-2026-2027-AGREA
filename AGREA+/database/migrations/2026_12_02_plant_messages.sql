-- AGREA - Plant Doctor conversation log.
-- One row per chat turn so follow-up questions reach the model with the
-- original diagnosis as context. Rows follow their scan on delete.

CREATE TABLE IF NOT EXISTS plant_messages (
    message_id  INT NOT NULL AUTO_INCREMENT,
    scan_id     INT NOT NULL,
    role        VARCHAR(12) NOT NULL,
    content     MEDIUMTEXT NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id),
    KEY idx_plant_messages_scan (scan_id, message_id),
    CONSTRAINT fk_plant_messages_scan
        FOREIGN KEY (scan_id) REFERENCES plant_scans (scan_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
