-- AGREA - Plant Doctor subscriptions.
-- Every attempt to buy a plan leaves one row here; a paid row extends the
-- user's subscription. Kept as an audit trail, never deleted.

CREATE TABLE IF NOT EXISTS payments (
    payment_id   INT NOT NULL AUTO_INCREMENT,
    user_id      INT NOT NULL,
    reference    VARCHAR(40) NOT NULL,
    plan         VARCHAR(20) NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    currency     CHAR(3) NOT NULL DEFAULT 'TND',
    status       VARCHAR(12) NOT NULL DEFAULT 'pending',
    provider     VARCHAR(20) NOT NULL DEFAULT 'demo',
    provider_ref VARCHAR(80) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at      DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (payment_id),
    UNIQUE KEY uq_payments_reference (reference),
    KEY idx_payments_user (user_id, created_at),
    CONSTRAINT fk_payments_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
