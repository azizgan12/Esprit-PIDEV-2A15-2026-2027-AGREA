CREATE TABLE IF NOT EXISTS platform_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NOT NULL,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO platform_settings (setting_key, setting_value) VALUES
    ('site_name', 'AGREA'),
    ('support_email', ''),
    ('registration_open', '1'),
    ('announcement', '')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

CREATE TABLE IF NOT EXISTS complaints (
    complaint_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'general',
    subject VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    admin_reply TEXT NULL,
    responded_by INT NULL,
    responded_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (complaint_id),
    KEY idx_complaints_user_date (user_id, created_at),
    KEY idx_complaints_status_date (status, created_at),
    CONSTRAINT fk_complaints_user
        FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_complaints_responder
        FOREIGN KEY (responded_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS training_courses (
    course_id INT NOT NULL AUTO_INCREMENT,
    course_key VARCHAR(80) NULL,
    title VARCHAR(160) NOT NULL,
    summary VARCHAR(1000) NOT NULL,
    curriculum MEDIUMTEXT NOT NULL,
    duration_hours DECIMAL(5,1) NOT NULL DEFAULT 1.0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (course_id),
    UNIQUE KEY uq_training_course_key (course_key),
    KEY idx_training_courses_active (is_active, created_at),
    CONSTRAINT fk_training_courses_creator
        FOREIGN KEY (created_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO training_courses
    (course_key, title, summary, curriculum, duration_hours, is_active)
VALUES (
    'farmer-foundations',
    'Farmer Foundations',
    'A practical introduction to planning a small farm, caring for crops, and preparing a safe harvest.',
    '1. Plan for your local climate and season. Choose crops suited to your land and water access.
2. Learn about your soil, improve it with suitable organic matter, and reduce erosion.
3. Choose quality seeds and follow the recommended planting depth and spacing.
4. Monitor crops and water needs regularly. Use water efficiently.
5. Prevent and identify plant-health problems. Prefer integrated pest management and follow local expert guidance and product labels for any treatment.
6. Harvest at the right maturity, handle produce hygienically, and store it appropriately.
7. Keep simple records of costs, planting dates, inputs, and harvests.',
    8.0,
    1
)
ON DUPLICATE KEY UPDATE course_key = VALUES(course_key);

CREATE TABLE IF NOT EXISTS training_enrollments (
    enrollment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id INT NOT NULL,
    user_id INT NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'enrolled',
    requested_at DATETIME NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (enrollment_id),
    UNIQUE KEY uq_training_enrollment (course_id, user_id),
    KEY idx_training_enrollment_status (status, created_at),
    CONSTRAINT fk_training_enrollment_course
        FOREIGN KEY (course_id) REFERENCES training_courses (course_id) ON DELETE CASCADE,
    CONSTRAINT fk_training_enrollment_user
        FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_training_enrollment_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
