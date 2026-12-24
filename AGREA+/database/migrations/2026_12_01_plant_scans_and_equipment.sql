-- AGREA - Plant Doctor and Equipment modules.
-- Run after the users table exists (users.user_id is the parent key).
-- Applied automatically once by config/upgrade.php on the first PDO connection;
-- importing it by hand twice is harmless because both tables use IF NOT EXISTS.

-- Plant Doctor: one row per uploaded leaf/plant photo plus its AI diagnosis.
CREATE TABLE IF NOT EXISTS plant_scans (
    scan_id        INT NOT NULL AUTO_INCREMENT,
    user_id        INT NOT NULL,
    image_path     VARCHAR(255) NOT NULL,
    crop           VARCHAR(100) NULL,
    notes          TEXT NULL,
    status         VARCHAR(20) NOT NULL DEFAULT 'pending',
    provider       VARCHAR(20) NULL,
    disease        VARCHAR(150) NULL,
    confidence     TINYINT UNSIGNED NULL,
    severity       VARCHAR(10) NULL,
    summary        TEXT NULL,
    treatment      TEXT NULL,
    prevention     TEXT NULL,
    error_message  VARCHAR(255) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    analyzed_at    TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (scan_id),
    KEY idx_plant_scans_user (user_id, created_at),
    CONSTRAINT fk_plant_scans_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Equipment: the inventory each member publishes to the shared catalogue.
CREATE TABLE IF NOT EXISTS equipment (
    equipment_id     INT NOT NULL AUTO_INCREMENT,
    user_id          INT NOT NULL,
    name             VARCHAR(120) NOT NULL,
    category         VARCHAR(40) NOT NULL DEFAULT 'other',
    brand            VARCHAR(80) NULL,
    condition_status VARCHAR(20) NOT NULL DEFAULT 'used',
    quantity         INT NOT NULL DEFAULT 1,
    price            DECIMAL(10,2) NULL,
    location         VARCHAR(255) NULL,
    description      TEXT NULL,
    image_path       VARCHAR(255) NULL,
    available        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (equipment_id),
    KEY idx_equipment_user (user_id),
    KEY idx_equipment_category (category),
    CONSTRAINT fk_equipment_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
